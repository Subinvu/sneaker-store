<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'hex_code',
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(SneakerVariant::class);
    }

    public function sneakerImages(): HasMany
    {
        return $this->hasMany(SneakerImage::class);
    }
}
