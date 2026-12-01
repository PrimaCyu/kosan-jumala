<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileRule implements ValidationRule
{
    /**
     * Jalankan validasi respon token Cloudflare Turnstile.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // 1. Jika fitur Turnstile dinonaktifkan di .env / config, bypass secara aman
        if (!config('services.turnstile.enabled', true)) {
            return;
        }

        $secretKey = config('services.turnstile.secret_key');
        $dummySecretKeys = [
            '1x00000000000000000000000000000000AA',
            '2x00000000000000000000000000000000AA',
            '3x00000000000000000000000000000000AA',
        ];

        // Pada environment production, tolak secret key kosong atau test key bawaan Cloudflare
        if (app()->environment('production')) {
            if (empty($secretKey) || in_array($secretKey, $dummySecretKeys, true)) {
                Log::critical('Konfigurasi Cloudflare Turnstile tidak valid pada environment production.');
                $fail('Konfigurasi keamanan bot sistem belum valid. Hubungi administrator.');
                return;
            }
        } elseif (empty($secretKey)) {
            return;
        }

        // 2. Token wajib ada dari input browser
        if (empty($value) || !is_string($value)) {
            $fail('Verifikasi keamanan bot (Cloudflare Turnstile) wajib diselesaikan.');
            return;
        }

        // 3. Verifikasi token ke API resmi Cloudflare Turnstile
        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => $secretKey,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if ($response->successful()) {
                $result = $response->json();

                if (!isset($result['success']) || $result['success'] !== true) {
                    Log::warning('Turnstile verification rejected by Cloudflare', [
                        'ip'          => request()->ip(),
                        'error-codes' => $result['error-codes'] ?? [],
                    ]);
                    $fail('Verifikasi bot gagal atau tiket keamanan telah kadaluarsa. Silakan coba kembali.');
                }
            } elseif ($response->clientError()) {
                Log::warning('Cloudflare Turnstile API client error: HTTP ' . $response->status());
                $fail('Permintaan verifikasi keamanan bot tidak valid. Silakan muat ulang halaman dan coba lagi.');
            } else {
                // Hanya fail-open pada gangguan server 5xx Cloudflare
                Log::warning('Cloudflare Turnstile API returned HTTP status: ' . $response->status());
            }
        } catch (\Throwable $e) {
            // Jika terjadi timeout jaringan atau DNS failure pada koneksi Cloudflare,
            // fail-open agar sistem tidak mengalami crash fatal 500.
            Log::warning('Cloudflare Turnstile connection failed: ' . $e->getMessage());
        }
    }
}
