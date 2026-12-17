<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'min_order_amount',
        'max_discount_amount',
        'usage_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:0',
            'min_order_amount' => 'decimal:0',
            'max_discount_amount' => 'decimal:0',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function hasBeenUsedBy(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }

        return $this->orders()
            ->where('user_id', $userId)
            ->where('order_status', '!=', 'cancelled')
            ->exists();
    }

    public function isValidForAmount(int $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        return $subtotal >= (int) $this->min_order_amount;
    }

    public function calculateDiscount(int $subtotal): int
    {
        if (! $this->isValidForAmount($subtotal)) {
            return 0;
        }

        if ($this->discount_type === 'percent') {
            $discount = (int) round($subtotal * ((int) $this->discount_value / 100));
            if ($this->max_discount_amount !== null) {
                $discount = min($discount, (int) $this->max_discount_amount);
            }

            return min($discount, $subtotal);
        }

        return min((int) $this->discount_value, $subtotal);
    }
}
