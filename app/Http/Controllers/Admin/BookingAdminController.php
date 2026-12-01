<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingApprovedMail;
use App\Mail\BookingRejectedMail;
use App\Models\BookingPayment;
use App\Models\SosialMedia;
use App\Models\Tamu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingAdminController extends Controller
{
    public function indexBooking(Request $request)
    {
        $baseScope = Tamu::query();

        // Calculate counts for tabs in a single grouped query
        $statusCounts = (clone $baseScope)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $countPending  = (int) ($statusCounts['pending'] ?? 0);
        $countApproved = (int) ($statusCounts['approved'] ?? 0);
        $countReject   = (int) ($statusCounts['reject'] ?? 0);
        $countAll      = (int) $statusCounts->sum();

        // Determine active status filter (defaults to pending if any pending exist, otherwise all)
        $statusFilter = $request->get('status');
        if (!$statusFilter || !in_array($statusFilter, ['pending', 'approved', 'reject', 'all'])) {
            $statusFilter = $countPending > 0 ? 'pending' : 'all';
        }

        // Build main query
        $query = (clone $baseScope)->with(['productKamarKosan.productKosan', 'processedBy']);

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(telp) LIKE ?', ["%{$search}%"])
                  ->orWhereHas('productKamarKosan', function ($sub) use ($search) {
                      $sub->whereRaw('LOWER(room) LIKE ?', ["%{$search}%"]);
                  });
            });
        }

        $bookings = $query->orderByDesc('updated_at')->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return response()->json($bookings);
        }

        return view('backend.dashboard.permintaan-booking.index', compact(
            'bookings',
            'statusFilter',
            'countPending',
            'countApproved',
            'countReject',
            'countAll'
        ));
    }

    public function approveBooking(Request $request, $tamu)
    {
        $id = $tamu instanceof Tamu ? $tamu->id : $tamu;
        $user = auth()->user();

        try {
            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $user) {
                $dataTamu = Tamu::with('productKamarKosan.productKosan')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($dataTamu->status === 'approved') {
                    return [
                        'already_approved' => true,
                        'tamu'             => $dataTamu,
                        'colliding'        => collect(),
                    ];
                }

                if ($dataTamu->status !== 'pending') {
                    throw new \DomainException('Hanya booking berstatus pending yang dapat disetujui. Booking yang sudah ditolak atau kedaluwarsa tidak dapat disetujui kembali.');
                }

                if (!is_null($dataTamu->checked_out_at)) {
                    throw new \DomainException('Booking ini sudah berstatus check-out sehingga tidak dapat disetujui kembali.');
                }

                $kamar = $dataTamu->product_kamar_kosan_id
                    ? \App\Models\ProductKamarKosan::withTrashed()
                        ->where('id', $dataTamu->product_kamar_kosan_id)
                        ->lockForUpdate()
                        ->first()
                    : null;

                if (!$kamar || $kamar->trashed() || !$kamar->isBookable()) {
                    throw new \DomainException('Tidak dapat menyetujui: Unit kamar sudah dihapus atau sedang tidak tersedia untuk dipesan.');
                }

                $startDay = \Carbon\Carbon::parse($dataTamu->start_date)->toDateString();
                $endDay   = \Carbon\Carbon::parse($dataTamu->end_date)->toDateString();

                // Cek apakah jadwal bertabrakan secara inklusif dengan booking lain yang sudah APPROVED dan belum check-out pada kamar ini
                $overlappingApproved = Tamu::where('product_kamar_kosan_id', $dataTamu->product_kamar_kosan_id)
                    ->where('status', 'approved')
                    ->whereNull('checked_out_at')
                    ->where('id', '!=', $dataTamu->id)
                    ->where(function ($query) use ($startDay, $endDay) {
                        $query->whereDate('start_date', '<=', $endDay)
                              ->whereDate('end_date', '>=', $startDay);
                    })
                    ->first();

                if ($overlappingApproved) {
                    $existingStart = \Carbon\Carbon::parse($overlappingApproved->start_date)->format('d M Y');
                    $existingEnd = \Carbon\Carbon::parse($overlappingApproved->end_date)->format('d M Y');
                    throw new \DomainException("Tidak dapat menyetujui: Kamar sudah terisi oleh penyewa '{$overlappingApproved->name}' pada periode {$existingStart} s/d {$existingEnd}.");
                }

                // Ambil dan kunci booking pending lain yang jadwalnya bertabrakan untuk auto-reject
                $collidingPending = Tamu::with('productKamarKosan.productKosan')
                    ->where('product_kamar_kosan_id', $dataTamu->product_kamar_kosan_id)
                    ->where('status', 'pending')
                    ->whereNull('checked_out_at')
                    ->where('id', '!=', $dataTamu->id)
                    ->where(function ($query) use ($startDay, $endDay) {
                        $query->whereDate('start_date', '<=', $endDay)
                              ->whereDate('end_date', '>=', $startDay);
                    })
                    ->lockForUpdate()
                    ->get();

                $approvedAt = now();
                $dataTamu->update([
                    'status'           => 'approved',
                    'processed_by'     => $user->id,
                    'processed_at'     => $approvedAt,
                    'rejection_reason' => null,
                ]);

                if (!$dataTamu->payments()->where('type', 'initial')->exists()) {
                    BookingPayment::create([
                        'tamu_id'           => $dataTamu->id,
                        'type'              => 'initial',
                        'payment_method'    => $dataTamu->payment_method ?: 'transfer',
                        'amount'            => (float) $dataTamu->total_price,
                        'base_amount'       => $dataTamu->base_price,
                        'discount_amount'   => $dataTamu->discount_amount,
                        'ppn_percentage'    => $dataTamu->ppn_percentage,
                        'ppn_amount'        => $dataTamu->ppn_amount,
                        'period_start'      => $startDay,
                        'period_end'        => $endDay,
                        'proof_of_transfer' => $dataTamu->proof_of_transfer,
                        'processed_by'      => $user->id,
                        'paid_at'           => $approvedAt,
                        'notes'             => 'Pembayaran awal booking disetujui.',
                    ]);
                }

                foreach ($collidingPending as $cp) {
                    $cp->update([
                        'status'           => 'reject',
                        'processed_by'     => $user->id,
                        'processed_at'     => now(),
                        'rejection_reason' => 'Kamar telah disetujui untuk pemohon booking lain pada periode tanggal yang sama.',
                    ]);
                }

                return [
                    'already_approved' => false,
                    'tamu'             => $dataTamu,
                    'colliding'        => $collidingPending,
                ];
            });
        } catch (\DomainException $e) {
            return back()->with('failed', $e->getMessage());
        }

        $dataTamu = $result['tamu'];
        $collidingPending = $result['colliding'];

        if ($result['already_approved']) {
            return back()->with('success', 'Booking atas nama ' . $dataTamu->name . ' sudah berstatus Disetujui sebelumnya.');
        }

        if ($dataTamu->productKamarKosan && $dataTamu->productKamarKosan->productKosan) {
            $dataTamu->productKamarKosan->productKosan->syncAvailableCount();
        }

        Cache::forget('home_kamar_list');
        Cache::forget('home_kosan_list');

        $waNumber = \App\Support\ContactHelper::whatsappFromSocials();

        // Kirim email konfirmasi persetujuan (Approved) & kwitansi PDF (di-render lazy oleh queue worker)
        try {
            if (!empty($dataTamu->email)) {
                $dataTamu->load(['productKamarKosan.productKosan']);
                Mail::to($dataTamu->email)->queue(new BookingApprovedMail($dataTamu, null, $waNumber));
            }
        } catch (\Exception $e) {
            Log::error('Gagal mengantrekan email approved booking ke ' . $dataTamu->email . ': ' . $e->getMessage());
        }

        // Kirim notifikasi penolakan ke pemohon booking yang bentrok jadwalnya
        foreach ($collidingPending as $cp) {
            try {
                if (!empty($cp->email)) {
                    Mail::to($cp->email)->queue(new BookingRejectedMail($cp, 'Kamar telah disetujui untuk pemohon booking lain pada periode tanggal yang sama.', $waNumber));
                }
            } catch (\Exception $e) {
                Log::error('Gagal mengantrekan email auto-reject booking ke ' . $cp->email . ': ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Permintaan booking atas nama ' . $dataTamu->name . ' telah disetujui (Approved) oleh ' . $user->name . '. Email konfirmasi resmi & kwitansi PDF telah dikirim ke penyewa.');
    }

    public function rejectBooking(Request $request, $tamu)
    {
        $id = $tamu instanceof Tamu ? $tamu->id : $tamu;
        $user = auth()->user();

        $request->validate([
            'reason_preset'    => 'nullable|string|max:255',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        // Determine rejection reason
        $reasonPreset = trim((string) $request->input('reason_preset', ''));
        $reasonCustom = trim(strip_tags((string) $request->input('rejection_reason', '')));

        if ($reasonCustom !== '') {
            $reason = $reasonCustom;
        } elseif ($reasonPreset !== '' && $reasonPreset !== 'other') {
            $reason = strip_tags($reasonPreset);
        } else {
            $reason = 'Ditolak oleh admin pengelola.';
        }

        try {
            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $user, $reason) {
                $dataTamu = Tamu::with('productKamarKosan.productKosan')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($dataTamu->status === 'approved') {
                    throw new \DomainException('Booking yang sudah disetujui (Approved) tidak dapat ditolak. Gunakan menu Check-Out jika penghuni telah selesai menyewa.');
                }

                if ($dataTamu->status === 'reject') {
                    if ($dataTamu->rejection_reason !== $reason) {
                        $dataTamu->update(['rejection_reason' => $reason]);
                    }
                    return ['already_rejected' => true, 'tamu' => $dataTamu];
                }

                $dataTamu->update([
                    'status'           => 'reject',
                    'processed_by'     => $user->id,
                    'processed_at'     => now(),
                    'rejection_reason' => $reason,
                ]);

                return ['already_rejected' => false, 'tamu' => $dataTamu];
            });
        } catch (\DomainException $e) {
            return back()->with('failed', $e->getMessage());
        }

        $dataTamu = $result['tamu'];

        if ($result['already_rejected']) {
            return back()->with('success', 'Booking atas nama ' . $dataTamu->name . ' sudah berstatus Ditolak sebelumnya.');
        }

        if ($dataTamu->productKamarKosan && $dataTamu->productKamarKosan->productKosan) {
            $dataTamu->productKamarKosan->productKosan->syncAvailableCount();
        }

        Cache::forget('home_kamar_list');
        Cache::forget('home_kosan_list');

        // Kirim email pemberitahuan penolakan (Rejected) tanpa lampiran PDF, disertai alasan & link bantuan WA
        try {
            if (!empty($dataTamu->email)) {
                $dataTamu->load(['productKamarKosan.productKosan']);
                $waNumber = \App\Support\ContactHelper::whatsappFromSocials();

                Mail::to($dataTamu->email)->queue(new BookingRejectedMail($dataTamu, $reason, $waNumber));
            }
        } catch (\Exception $e) {
            Log::error('Gagal mengantrekan email rejected booking ke ' . $dataTamu->email . ': ' . $e->getMessage());
        }

        return back()->with('success', 'Permintaan booking atas nama ' . $dataTamu->name . ' telah ditolak (Rejected) oleh ' . $user->name . '. Email pemberitahuan alasan penolakan telah dikirim ke penyewa.');
    }

    public function viewProof($tamu)
    {
        $id = $tamu instanceof Tamu ? $tamu->id : $tamu;
        $dataTamu = Tamu::with('productKamarKosan.productKosan')->findOrFail($id);

        if (empty($dataTamu->proof_of_transfer)) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($dataTamu->proof_of_transfer)) {
            return \Illuminate\Support\Facades\Storage::disk('local')->response($dataTamu->proof_of_transfer);
        }

        abort(404, 'File bukti transfer tidak ditemukan di storage.');
    }
}
