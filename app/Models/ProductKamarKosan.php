<?php

namespace App\Models;

use App\Models\Concerns\HasVideoMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductKamarKosan extends Model
{
    use SoftDeletes, HasVideoMedia;
    protected $fillable = [
        'product_kosan_id',
        'room',
        'tipe_kamar',
        'luas_kamar',
        'lantai',
        'description',
        'catatan',
        'status_ketersediaan',
        'fasilitas',
        'cumulative_discount',
        'gmaps',
        'video_path',
        'video_url',
        'views',
    ];
    protected $touches = ['productKosan'];
    protected $appends = ['room_status', 'primary_image'];

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($kamar) {
            if ($kamar->isForceDeleting()) {
                foreach ($kamar->productKamarImageKosan as $kamarImage) {
                    $kamarImage->delete();
                }
            }
        });
    }

    public function productKosan(){
        return $this->belongsTo(ProductKosan::class,'product_kosan_id');
    }

    public function productKamarImageKosan(){
        return $this->hasMany(ProductKamarImageKosan::class);
    }

    public function priceKamar(){
        return $this->hasMany(PriceKamar::class);
    }

    public function tamu(){
        return $this->hasMany(Tamu::class,'product_kamar_kosan_id');
    }

    /**
     * Penyewa aktif yang sedang menempati kamar hari ini (status approved & dalam rentang sewa).
     */
    public function getActiveTenantAttribute()
    {
        $today = now()->toDateString();
        if ($this->relationLoaded('tamu')) {
            return $this->tamu
                ->where('status', 'approved')
                ->filter(function ($t) use ($today) {
                    if (!is_null($t->checked_out_at)) {
                        return false;
                    }
                    try {
                        $start = \Carbon\Carbon::parse($t->start_date)->toDateString();
                        $end = \Carbon\Carbon::parse($t->end_date)->toDateString();
                        return $start <= $today && $end >= $today;
                    } catch (\Exception $e) {
                        return false;
                    }
                })
                ->sortByDesc('end_date')
                ->first();
        }

        return $this->tamu()
            ->where('status', 'approved')
            ->whereNull('checked_out_at')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('end_date')
            ->first();
    }

    /**
     * Booking approved untuk jadwal masa depan (belum masuk periode sewa).
     */
    public function getUpcomingTenantAttribute()
    {
        $today = now()->toDateString();
        if ($this->relationLoaded('tamu')) {
            return $this->tamu
                ->where('status', 'approved')
                ->filter(function ($t) use ($today) {
                    return is_null($t->checked_out_at)
                        && \Carbon\Carbon::parse($t->start_date)->toDateString() > $today;
                })
                ->sortBy('start_date')
                ->first();
        }

        return $this->tamu()
            ->where('status', 'approved')
            ->whereNull('checked_out_at')
            ->whereDate('start_date', '>', $today)
            ->orderBy('start_date', 'asc')
            ->first();
    }

    /**
     * Booking pending aktif (2 jam tanpa bukti / 24 jam jika sudah upload bukti atau COD).
     */
    public function getPendingTenantAttribute()
    {
        if ($this->relationLoaded('tamu')) {
            return $this->tamu
                ->filter(fn ($t) => is_null($t->checked_out_at) && $t->isActivePending())
                ->sortByDesc('created_at')
                ->first();
        }

        return $this->tamu()
            ->whereNull('checked_out_at')
            ->activePending()
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * Apakah unit kamar diaktifkan untuk pemesanan publik.
     */
    public function isBookable(): bool
    {
        return ($this->status_ketersediaan ?? 'tersedia') !== 'tidak_tersedia';
    }

    /**
     * Status ketersediaan kamar riil: 'terisi' | 'tidak_tersedia' | 'pending' | 'kosong'.
     */
    public function getRoomStatusAttribute(): string
    {
        if ($this->active_tenant) {
            return 'terisi';
        }
        if (!$this->isBookable()) {
            return 'tidak_tersedia';
        }
        if ($this->pending_tenant) {
            return 'pending';
        }
        return 'kosong';
    }

    /**
     * Data harga bulanan.
     */
    public function getMonthlyPriceAttribute()
    {
        if ($this->relationLoaded('priceKamar')) {
            return $this->priceKamar->where('kategori', 'bulan')->first();
        }
        return $this->priceKamar()->where('kategori', 'bulan')->first();
    }

    /**
     * Data harga tahunan.
     */
    public function getYearlyPriceAttribute()
    {
        if ($this->relationLoaded('priceKamar')) {
            return $this->priceKamar->where('kategori', 'tahun')->first();
        }
        return $this->priceKamar()->where('kategori', 'tahun')->first();
    }

    /**
     * Foto utama kamar.
     */
    public function getPrimaryImageAttribute()
    {
        if ($this->relationLoaded('productKamarImageKosan')) {
            return $this->productKamarImageKosan->first();
        }
        return $this->productKamarImageKosan()->first();
    }
}
