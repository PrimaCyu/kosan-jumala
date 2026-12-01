<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Tamu extends Model
{
    use SoftDeletes;

    public const UNPAID_PENDING_HOURS = 2;
    public const PAID_PENDING_HOURS = 24;

    protected $fillable = [
        'product_kamar_kosan_id',
        'name',
        'telp',
        'email',
        'start_time',
        'start_date',
        'end_date',
        'payment_method',
        'proof_of_transfer',
        'total_price',
        'base_price',
        'discount_amount',
        'ppn_percentage',
        'ppn_amount',
        'status',
        'access_token',
        'processed_by',
        'processed_at',
        'checked_out_at',
        'rejection_reason',
    ];

    protected $hidden = [
        'access_token',
        'proof_of_transfer',
    ];

    protected $casts = [
        'processed_at'    => 'datetime',
        'checked_out_at'  => 'datetime',
        'start_date'      => 'date',
        'end_date'        => 'date',
        'total_price'     => 'decimal:2',
        'base_price'      => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'ppn_percentage'  => 'decimal:2',
        'ppn_amount'      => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($tamu) {
            if (empty($tamu->access_token)) {
                $tamu->access_token = bin2hex(random_bytes(32));
            }
        });

        // Hanya hapus file bukti transfer fisik saat forceDelete agar soft delete & audit log tetap utuh
        static::forceDeleting(function ($tamu) {
            $paths = collect([$tamu->proof_of_transfer]);
            if (method_exists($tamu, 'payments')) {
                $paths = $paths->merge($tamu->payments()->pluck('proof_of_transfer'));
            }

            foreach ($paths->filter()->unique() as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
                if (Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->delete($path);
                }
            }
        });
    }

    public function productKamarKosan(){
        return $this->belongsTo(ProductKamarKosan::class,'product_kamar_kosan_id')->withTrashed();
    }

    public function processedBy(){
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function payments()
    {
        return $this->hasMany(BookingPayment::class, 'tamu_id')->orderBy('paid_at');
    }

    public function hasSubmittedPaymentOrCod(): bool
    {
        return !empty($this->proof_of_transfer) || strtolower((string) $this->payment_method) === 'cash';
    }

    public function isActivePending(?int $unpaidHours = null, ?int $paidHours = null): bool
    {
        if ($this->status !== 'pending' || !$this->created_at) {
            return false;
        }

        $hours = $this->hasSubmittedPaymentOrCod()
            ? ($paidHours ?? self::PAID_PENDING_HOURS)
            : ($unpaidHours ?? self::UNPAID_PENDING_HOURS);

        return $this->created_at->greaterThanOrEqualTo(now()->subHours($hours));
    }

    public function scopeNotCheckedOut(Builder $query): Builder
    {
        return $query->whereNull('checked_out_at');
    }

    public function scopeActivePending(Builder $query, ?int $unpaidHours = null, ?int $paidHours = null): Builder
    {
        $unpaidCutoff = now()->subHours($unpaidHours ?? self::UNPAID_PENDING_HOURS);
        $paidCutoff = now()->subHours($paidHours ?? self::PAID_PENDING_HOURS);

        return $query->where('status', 'pending')
            ->where(function (Builder $q) use ($unpaidCutoff, $paidCutoff) {
                $q->where(function (Builder $paidQ) use ($paidCutoff) {
                    $paidQ->where(function (Builder $hasProofOrCash) {
                        $hasProofOrCash->where(function (Builder $proofQ) {
                            $proofQ->whereNotNull('proof_of_transfer')
                                   ->where('proof_of_transfer', '!=', '');
                        })->orWhereRaw('LOWER(payment_method) = ?', ['cash']);
                    })->where('created_at', '>=', $paidCutoff);
                })->orWhere(function (Builder $unpaidQ) use ($unpaidCutoff) {
                    $unpaidQ->where(function (Builder $noProof) {
                        $noProof->whereNull('proof_of_transfer')
                                ->orWhere('proof_of_transfer', '=', '');
                    })->whereRaw("LOWER(COALESCE(payment_method, '')) != ?", ['cash'])
                      ->where('created_at', '>=', $unpaidCutoff);
                });
            });
    }

    public function scopeOccupyingDates(Builder $query): Builder
    {
        return $query->whereNull('checked_out_at')
            ->where(function (Builder $q) {
                $q->where('status', 'approved')
                  ->orWhere(function (Builder $pendingQ) {
                      $pendingQ->activePending();
                  });
            });
    }

    /**
     * Mengubah format nomor HP lokal Indonesia (08xx, 8xx, +62xx)
     * menjadi standar nomor internasional WhatsApp (628xxx).
     */
    public static function formatToWhatsapp(?string $number): string
    {
        if (!$number) {
            return '';
        }

        // Hapus semua karakter selain angka
        $clean = preg_replace('/[^0-9]/', '', $number);

        // Jika diawali 08 (misal: 08123456789) -> ubah 0 di depan jadi 62
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            // Jika user mengetik langsung 812... tanpa 0 dan tanpa 62
            $clean = '62' . $clean;
        }

        return $clean;
    }

    /**
     * Accessor untuk nomor WhatsApp valid internasional (wa.me/{$tamu->whatsapp_number})
     */
    public function getWhatsappNumberAttribute(): string
    {
        return self::formatToWhatsapp($this->telp);
    }

    /**
     * Accessor untuk format tampilan nomor lokal (08xx)
     */
    public function getFormattedTelpAttribute(): string
    {
        $clean = preg_replace('/[^0-9]/', '', $this->telp ?? '');
        if (str_starts_with($clean, '62')) {
            $clean = '0' . substr($clean, 2);
        }
        return $clean ?: ($this->telp ?? '');
    }

    /**
     * Accessor untuk nama metode pembayaran yang ramah pengguna.
     */
    public function getPaymentMethodLabelAttribute(): string
    {
        if (!$this->payment_method) {
            return '-';
        }
        $map = \Illuminate\Support\Facades\Cache::remember('payment_methods_label_map', 3600, function () {
            return PaymentMethod::pluck('name', 'code')
                ->mapWithKeys(fn ($name, $code) => [strtolower((string) $code) => $name])
                ->toArray();
        });
        $key = strtolower((string) $this->payment_method);
        return $map[$key] ?? strtoupper((string) $this->payment_method);
    }
}
