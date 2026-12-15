<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturn extends Model
{
    protected $fillable = [
        'payment_id', 'user_id', 'product_id', 'variant_id', 'quantity', 'reason', 'proof_image',
        'status', 'admin_notes', 'refund_status', 'refund_method', 'refund_amount', 'refund_reference', 'refunded_at',
    ];

    protected $casts = ['refund_amount' => 'decimal:2', 'refunded_at' => 'datetime'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(produk::class, 'product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
