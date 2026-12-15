<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $table = 'payments';

    protected $fillable = [
        'user_id',
        'address_id',
        'voucher_id',
        'voucher_code',
        'invoice_number',
        'customer_name',
        'customer_email',
        'items',
        'subtotal',
        'shipping',
        'shipping_cost',
        'courier',
        'discount',
        'total',
        'transaction_id',
        'status',
        'payment_method',
        'paid_at',
        'stock_reserved_at',
        'stock_released_at',
    ];

    protected $casts = [
        'items' => 'json',
        'shipping' => 'json',
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_at' => 'datetime',
        'stock_reserved_at' => 'datetime',
        'stock_released_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    public function sellerItemNetAmount(array $item, int $sellerId, ?int $quantity = null): float
    {
        $quantity ??= (int) ($item['quantity'] ?? 0);
        $lineTotal = (float) ($item['harga'] ?? 0) * $quantity;
        $voucherSellerId = $this->voucher?->seller_id;

        if ($voucherSellerId === null || (int) $voucherSellerId !== $sellerId) {
            return round($lineTotal, 2);
        }

        $eligibleSubtotal = collect($this->items ?? [])
            ->filter(fn ($line) => (int) ($line['seller_id'] ?? 0) === $sellerId)
            ->sum(fn ($line) => (float) ($line['harga'] ?? 0) * (int) ($line['quantity'] ?? 0));
        $discountShare = $eligibleSubtotal > 0 ? (float) $this->discount * ($lineTotal / $eligibleSubtotal) : 0;

        return round(max(0, $lineTotal - $discountShare), 2);
    }
}
