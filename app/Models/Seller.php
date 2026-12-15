<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Seller extends Model
{
    protected $fillable = [
        'user_id',
        'nama_toko',
        'avatar',
        'alamat',
        'city_id',
        'city_name',
        'no_telp',
        'email',
        'balance',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? Storage::disk('public')->url($this->avatar) : null;
    }

    public function products()
    {
        return $this->hasMany(produk::class, 'seller_id');
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }
}
