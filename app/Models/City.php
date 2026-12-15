<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class City extends Model
{
    protected $table = 'cities';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = ['id', 'province_id', 'name', 'type', 'postal_code'];

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /**
     * Nama kota lengkap dengan tipe, misal "Kota Bandung".
     */
    public function getFullNameAttribute(): string
    {
        return trim(($this->type ? $this->type.' ' : '').$this->name);
    }
}
