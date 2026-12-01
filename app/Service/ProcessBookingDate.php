<?php

namespace App\Service;

use App\Models\ProductKamarKosan;
use App\Models\Tamu;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProcessBookingDate
{
    /**
     * Menghitung rentang tanggal booking dan memvalidasi ketersediaan jadwal kamar.
     *
     * @param int|string $product_kamar_kosan
     * @param Request $request
     * @param int|string|null $ignoreTamuId Digunakan saat perpanjangan/renew booking
     * @return array
     */
    public function calculateBookingRange($product_kamar_kosan, Request $request, $ignoreTamuId = null)
    {
        $jam    = max(0, (int) $request->input('jam', 0));
        $hari   = max(0, (int) $request->input('hari', 0));
        $minggu = max(0, (int) $request->input('minggu', 0));
        $bulan  = max(0, (int) $request->input('bulan', 0));
        $tahun  = max(0, (int) $request->input('tahun', 0));

        if (($jam + $hari + $minggu + $bulan + $tahun) <= 0) {
            return [
                'status'  => false,
                'message' => 'Pilih minimal salah satu durasi sewa (jam, hari, minggu, bulan, atau tahun).'
            ];
        }

        try {
            $startDateTimeString = $request->start_date . ' ' . ($request->start_time ?: '12:00:00');
            $startDate = Carbon::parse($startDateTimeString);
        } catch (\Exception $e) {
            return [
                'status'  => false,
                'message' => 'Format tanggal atau waktu masuk tidak valid.'
            ];
        }

        $endDate = $startDate->copy()
                    ->addYearsNoOverflow($tahun)
                    ->addMonthsNoOverflow($bulan)
                    ->addWeeks($minggu)
                    ->addDays($hari)
                    ->addHours($jam);

        $startDay = $startDate->toDateString();
        $endDay   = $endDate->toDateString();

        // Dua interval tanggal inklusif [A_start, A_end] dan [B_start, B_end] bertabrakan jika:
        // A_start <= B_end DAN A_end >= B_start (selaras dengan kalender Flatpickr)
        $isBooked = Tamu::where('product_kamar_kosan_id', $product_kamar_kosan)
            ->occupyingDates()
            ->when($ignoreTamuId, function ($query, $id) {
                return $query->where('id', '!=', $id);
            })
            ->where(function ($query) use ($startDay, $endDay) {
                $query->whereDate('start_date', '<=', $endDay)
                      ->whereDate('end_date', '>=', $startDay);
            })
            ->exists();

        if ($isBooked) {
            return [
                'status'  => false,
                'message' => 'Kamar sudah terisi atau sudah dibooking pada rentang jadwal tersebut. Silakan pilih tanggal/jam lain.'
            ];
        }

        return [
            'status' => true,
            'start'  => $startDay,
            'end'    => $endDay,
        ];
    }

    /**
     * Menghitung rincian lengkap harga sewa secara aman di server (anti manipulasi client).
     */
    public function calculateBookingBreakdown(ProductKamarKosan $kamar, Request $request): array
    {
        $durationMap = [
            'jam'    => max(0, (int) $request->input('jam', 0)),
            'hari'   => max(0, (int) $request->input('hari', 0)),
            'minggu' => max(0, (int) $request->input('minggu', 0)),
            'bulan'  => max(0, (int) $request->input('bulan', 0)),
            'tahun'  => max(0, (int) $request->input('tahun', 0)),
        ];

        $filled = array_filter($durationMap, fn($qty) => $qty > 0);
        if (empty($filled)) {
            throw new \DomainException('Pilih minimal salah satu paket durasi sewa yang valid.');
        }
        $isSingleInput = count($filled) === 1;
        $isMultipleInputs = count($filled) > 1;

        $totalBasePrice = 0.0;
        $totalDiscountAmount = 0.0;
        $prices = $kamar->priceKamar;

        foreach ($durationMap as $cat => $qty) {
            if ($qty > 0) {
                $pInfo = $this->getCategoryPriceAndDiscount($prices, $cat);

                // Keamanan Kritis: Tolak jika kamar tidak memiliki tarif untuk jenis durasi ini
                if ($pInfo['price'] <= 0) {
                    throw new \DomainException("Kamar ini tidak menyediakan paket sewa per-{$cat}. Silakan pilih paket durasi yang tersedia untuk kamar ini.");
                }

                $subtotal = $pInfo['price'] * $qty;
                $totalBasePrice += $subtotal;

                if ($isSingleInput) {
                    $discVal = $pInfo['discount'];
                    if ($discVal <= 0 && $cat === 'bulan') {
                        $discVal = (float) ($kamar->cumulative_discount ?? 0);
                    }
                    if ($discVal > 0) {
                        if ($discVal <= 100) {
                            $totalDiscountAmount = ($subtotal * $discVal) / 100;
                        } else {
                            $totalDiscountAmount = $discVal * $qty;
                        }
                    }
                }
            }
        }

        if ($totalBasePrice <= 0) {
            throw new \DomainException('Total biaya sewa dasar tidak valid (Rp 0). Silakan periksa kembali durasi yang dipilih.');
        }

        $cumulativeDiscount = (float) ($kamar->cumulative_discount ?? 0);
        if ($isMultipleInputs && $cumulativeDiscount > 0) {
            if ($cumulativeDiscount <= 100) {
                $totalDiscountAmount = ($totalBasePrice * $cumulativeDiscount) / 100;
            } else {
                $totalDiscountAmount = $cumulativeDiscount;
            }
        }

        if ($totalDiscountAmount > $totalBasePrice) {
            $totalDiscountAmount = $totalBasePrice;
        }

        $priceAfterDiscount = $totalBasePrice - $totalDiscountAmount;
        $kosan = ($kamar->relationLoaded('productKosan') && $kamar->productKosan)
            ? $kamar->productKosan
            : ($kamar->productKosan()->first() ?? \App\Models\ProductKosan::jumala());
        $ppnPercentage = $kosan ? $kosan->effective_ppn : 12.0;
        $ppnAmount = round($priceAfterDiscount * ($ppnPercentage / 100.0), 0);
        $grandTotal = round($priceAfterDiscount + $ppnAmount, 0);

        if ($grandTotal <= 0) {
            throw new \DomainException('Total biaya sewa akhir tidak valid (Rp 0). Transaksi booking dibatalkan.');
        }

        return [
            'base_price'           => round($totalBasePrice, 2),
            'discount_amount'      => round($totalDiscountAmount, 2),
            'price_after_discount' => round($priceAfterDiscount, 2),
            'ppn_percentage'       => round($ppnPercentage, 2),
            'ppn_amount'           => round($ppnAmount, 2),
            'grand_total'          => (float) $grandTotal,
        ];
    }

    /**
     * Menghitung total harga sewa secara aman di server (anti manipulasi client).
     *
     * @param ProductKamarKosan $kamar
     * @param Request $request
     * @return float
     */
    public function calculateBookingPrice(ProductKamarKosan $kamar, Request $request): float
    {
        return (float) $this->calculateBookingBreakdown($kamar, $request)['grand_total'];
    }

    /**
     * Mencari harga dan diskon berdasarkan nama kategori durasi.
     *
     * @param iterable $prices
     * @param string $categoryName
     * @return array
     */
    private function getCategoryPriceAndDiscount($prices, string $categoryName): array
    {
        $key = strtolower(trim($categoryName));
        if ($prices) {
            foreach ($prices as $item) {
                $itemCat = strtolower(trim($item->kategori ?? ''));
                if ($itemCat === $key || str_starts_with($itemCat, $key) || str_starts_with($key, $itemCat)) {
                    return [
                        'price'    => (float) ($item->price ?? 0),
                        'discount' => (float) ($item->discount ?? 0),
                    ];
                }
            }
        }

        return ['price' => 0.0, 'discount' => 0.0];
    }
}

