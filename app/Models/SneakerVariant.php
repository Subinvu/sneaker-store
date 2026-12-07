<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SneakerVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'sneaker_id',
        'color_id',
        'size_id',
        'sku',
        'price_override',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_override' => 'decimal:0',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sneaker(): BelongsTo
    {
        return $this->belongsTo(Sneaker::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    public function getFinalPriceAttribute(): int
    {
        return (int) ($this->price_override ?? $this->sneaker?->effective_price ?? 0);
    }
}
