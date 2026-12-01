<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingPayment extends Model
{
    protected $fillable = [
        'tamu_id',
        'type',
        'payment_method',
        'amount',
        'base_amount',
        'discount_amount',
        'ppn_percentage',
        'ppn_amount',
        'period_start',
        'period_end',
        'proof_of_transfer',
        'processed_by',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'base_amount'     => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'ppn_percentage'  => 'decimal:2',
        'ppn_amount'      => 'decimal:2',
        'period_start'    => 'date',
        'period_end'      => 'date',
        'paid_at'         => 'datetime',
    ];

    public function tamu()
    {
        return $this->belongsTo(Tamu::class, 'tamu_id')->withTrashed();
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
