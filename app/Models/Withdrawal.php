<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = [
        'seller_id',
        'amount',
        'bank_name',
        'account_number',
        'account_name',
        'status',
        'notes',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    protected static function booted(): void
    {
        static::updated(function (Withdrawal $withdrawal) {
            if ($withdrawal->wasChanged('status')
                && $withdrawal->getOriginal('status') === 'pending'
                && $withdrawal->status === 'rejected') {
                $withdrawal->seller->increment('balance', $withdrawal->amount);
            }
        });
    }
}
