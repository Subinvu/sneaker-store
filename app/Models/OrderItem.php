<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'sneaker_id',
        'variant_id',
        'sneaker_name_snapshot',
        'sku_snapshot',
        'color_snapshot',
        'size_snapshot',
        'thumbnail_snapshot',
        'unit_price',
        'quantity',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:0',
            'quantity' => 'integer',
            'line_total' => 'decimal:0',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function sneaker(): BelongsTo
    {
        return $this->belongsTo(Sneaker::class)->withTrashed();
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(SneakerVariant::class, 'variant_id');
    }

    public function getThumbUrlAttribute(): string
    {
        if (! $this->thumbnail_snapshot) {
            return asset('images/no-sneaker.svg');
        }

        if (str_starts_with($this->thumbnail_snapshot, 'http://') || str_starts_with($this->thumbnail_snapshot, 'https://')) {
            return $this->thumbnail_snapshot;
        }

        return asset('storage/' . $this->thumbnail_snapshot);
    }
}
