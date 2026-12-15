<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Kategori extends Model
{
    protected $fillable = ['nama_kategori', 'slug', 'deskripsi'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (! $model->slug) {
                $model->slug = Str::slug($model->nama_kategori);
            }
        });

        static::updating(function ($model) {
            if (! $model->slug) {
                $model->slug = Str::slug($model->nama_kategori);
            }
        });
    }

    public function produk()
    {
        return $this->hasMany(produk::class, 'kategori_id');
    }
}
