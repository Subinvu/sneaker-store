<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sneaker extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'category_id',
        'name',
        'slug',
        'style_code',
        'silhouette',
        'gender',
        'fit_note',
        'upper_material',
        'price',
        'sale_price',
        'release_date',
        'description',
        'thumbnail_path',
        'status',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:0',
            'sale_price' => 'decimal:0',
            'release_date' => 'date',
            'is_featured' => 'boolean',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(SneakerVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(SneakerImage::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function wishlistedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wishlists')
            ->withPivot('created_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getThumbUrlAttribute(): string
    {
        $path = $this->thumbnail_path;

        if (! $path) {
            $firstImage = $this->relationLoaded('images')
                ? $this->images->first()
                : $this->images()->first();
            $path = $firstImage?->image_path;
        }

        if (! $path) {
            return asset('images/no-sneaker.svg');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/' . $path);
    }

    public function getEffectivePriceAttribute(): int
    {
        return (int) ($this->sale_price ?? $this->price);
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->sale_price || $this->price <= 0 || $this->sale_price >= $this->price) {
            return 0;
        }

        return (int) round((($this->price - $this->sale_price) / $this->price) * 100);
    }
}
