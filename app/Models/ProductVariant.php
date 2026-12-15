<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'name', 'price_adjustment', 'stock'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(produk::class, 'product_id');
    }
}