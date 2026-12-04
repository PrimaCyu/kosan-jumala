<?php

namespace App\Support;

use App\Models\SosialMedia;

class ContactHelper
{
    public const DEFAULT_WHATSAPP = '13106292286';

    /**
     * Normalize raw WhatsApp URL or phone number into international E.164 digits (defaults to 62 for local 0/8 prefixes).
     */
    public static function normalizeWhatsappNumber(?string $raw, string $default = self::DEFAULT_WHATSAPP): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $raw);

        if ($digits === '' || strlen($digits) < 8) {
            return $default;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Resolve normalized WhatsApp number from SosialMedia collection or database.
     */
    public static function whatsappFromSocials($sosialMedias = null, string $default = self::DEFAULT_WHATSAPP): string
    {
        if ($sosialMedias === null) {
            $waSosmed = SosialMedia::where('title', 'like', '%whatsapp%')
                ->orWhere('url', 'like', '%wa.me%')
                ->first();

            return $waSosmed
                ? self::normalizeWhatsappNumber((string) ($waSosmed->url ?? $waSosmed->link ?? ''), $default)
                : $default;
        }

        $waSosmed = collect($sosialMedias)->first(function ($s) {
            $title = strtolower((string) ($s->title ?? $s->name ?? $s->platform ?? ''));
            $url = strtolower((string) ($s->url ?? $s->link ?? ''));

            return str_contains($title, 'whatsapp')
                || $title === 'wa'
                || str_contains($title, 'wa ')
                || str_contains($url, 'wa.me');
        });

        if (!$waSosmed) {
            return $default;
        }

        return self::normalizeWhatsappNumber((string) ($waSosmed->url ?? $waSosmed->link ?? ''), $default);
    }
}
