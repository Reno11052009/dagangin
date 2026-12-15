<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'recipient_name',
        'phone',
        'address',
        'province_id',
        'city_id',
        'province_code',
        'city_code',
        'province_name',
        'city_name',
        'postal_code',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Address $address) {
            if ($address->is_default) {
                $otherAddresses = static::where('user_id', $address->user_id);

                if ($address->exists) {
                    $otherAddresses->whereKeyNot($address->getKey());
                }

                $otherAddresses->update(['is_default' => false]);
            }
        });
    }
}
