<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'seller_id',
        'type',
        'value',
        'min_purchase',
        'max_discount',
        'quota',
        'used',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    public function seller()
    {
        return $this->belongsTo(Seller::class);
    }

    protected $casts = [
        'value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'quota' => 'integer',
        'used' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Apakah voucher masih dapat dipakai saat ini.
     */
    public function isUsable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->quota !== null && $this->used >= $this->quota) {
            return false;
        }

        return true;
    }

    /**
     * Hitung potongan harga untuk subtotal tertentu.
     */
    public function discountFor(float $subtotal): float
    {
        if ($subtotal < (float) $this->min_purchase) {
            return 0.0;
        }

        $discount = $this->type === 'percent'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        // Potongan tidak boleh melebihi subtotal.
        return round(min($discount, $subtotal), 2);
    }
}
