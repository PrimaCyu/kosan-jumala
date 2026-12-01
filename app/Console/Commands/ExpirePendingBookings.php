<?php

namespace App\Console\Commands;

use App\Mail\BookingRejectedMail;
use App\Models\SosialMedia;
use App\Models\Tamu;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ExpirePendingBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kosan:expire-pending {--hours=2 : Batas jam untuk booking belum upload bukti} {--paid-hours=24 : Batas jam untuk booking sudah upload bukti / COD}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membatalkan secara otomatis reservasi pending yang melebihi batas waktu SLA demi menjaga ketersediaan kamar';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $unpaidHours = max(1, (int) $this->option('hours'));
        $paidHours = max(1, (int) $this->option('paid-hours'));

        $unpaidThreshold = now()->subHours($unpaidHours);
        $paidThreshold = now()->subHours($paidHours);

        $staleBookings = Tamu::with('productKamarKosan.productKosan')
            ->where('status', 'pending')
            ->where(function ($q) use ($unpaidThreshold, $paidThreshold) {
                $q->where(function ($paidQ) use ($paidThreshold) {
                    $paidQ->where(function ($hasProofOrCash) {
                        $hasProofOrCash->where(function ($proofQ) {
                            $proofQ->whereNotNull('proof_of_transfer')
                                   ->where('proof_of_transfer', '!=', '');
                        })->orWhereRaw('LOWER(payment_method) = ?', ['cash']);
                    })->where('created_at', '<=', $paidThreshold);
                })->orWhere(function ($unpaidQ) use ($unpaidThreshold) {
                    $unpaidQ->where(function ($noProof) {
                        $noProof->whereNull('proof_of_transfer')
                                ->orWhere('proof_of_transfer', '=', '');
                    })->whereRaw("LOWER(COALESCE(payment_method, '')) != ?", ['cash'])
                      ->where('created_at', '<=', $unpaidThreshold);
                });
            })
            ->get();

        if ($staleBookings->isEmpty()) {
            $this->info("Tidak ada booking pending yang kedaluwarsa (unpaid: > {$unpaidHours}j, paid/COD: > {$paidHours}j).");
            return 0;
        }

        $waSosmed = SosialMedia::where('title', 'like', '%whatsapp%')->orWhere('url', 'like', '%wa.me%')->first();
        $waNumber = '6282146138847';
        if ($waSosmed && preg_match('/[0-9]{9,15}/', (string) $waSosmed->url, $m)) {
            $waNumber = $m[0];
        }

        $count = 0;
        $kosanIds = [];

        foreach ($staleBookings as $booking) {
            $isPaidOrCod = $booking->hasSubmittedPaymentOrCod();
            $limitHours = $isPaidOrCod ? $paidHours : $unpaidHours;
            $reason = $isPaidOrCod
                ? "Batas waktu verifikasi admin (1x{$limitHours} jam) telah berakhir."
                : "Batas waktu pembayaran habis (otomatis kedaluwarsa setelah {$limitHours} jam).";

            $booking->update([
                'status'           => 'reject',
                'rejection_reason' => $reason,
                'processed_at'     => now(),
            ]);

            if (!empty($booking->email)) {
                try {
                    Mail::to($booking->email)->queue(new BookingRejectedMail($booking, $reason, $waNumber));
                } catch (\Exception $e) {
                    Log::error('Gagal mengirim email expired booking ke ' . $booking->email . ': ' . $e->getMessage());
                }
            }

            if ($booking->productKamarKosan && $booking->productKamarKosan->product_kosan_id) {
                $kosanIds[] = $booking->productKamarKosan->product_kosan_id;
            }
            $count++;
        }

        // Sinkronkan ketersediaan kamar pada kosan terkait
        $affectedKosans = \App\Models\ProductKosan::whereIn('id', array_unique($kosanIds))->get();
        foreach ($affectedKosans as $kosan) {
            $kosan->syncAvailableCount();
        }

        Cache::forget('home_kamar_list');
        Cache::forget('home_kosan_list');

        $this->info("Berhasil membatalkan {$count} booking pending yang kedaluwarsa.");
        Log::info("Command kosan:expire-pending membatalkan {$count} booking pending kedaluwarsa.");

        return 0;
    }
}
