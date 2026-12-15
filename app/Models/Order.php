<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'user_id',
        'coupon_id',
        'coupon_code_snapshot',
        'customer_name',
        'customer_phone',
        'customer_email',
        'province',
        'district',
        'ward',
        'address_detail',
        'subtotal',
        'discount_amount',
        'shipping_fee',
        'total_amount',
        'payment_method',
        'payment_status',
        'order_status',
        'tracking_code',
        'note',
        'cancelled_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:0',
            'discount_amount' => 'decimal:0',
            'shipping_fee' => 'decimal:0',
            'total_amount' => 'decimal:0',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getFullAddressAttribute(): string
    {
        return implode(', ', array_filter([
            $this->address_detail,
            $this->ward,
            $this->district,
            $this->province,
        ]));
    }

    public function getVietQrUrlAttribute(): ?string
    {
        if ($this->payment_method !== 'bank_transfer') {
            return null;
        }

        $bankCode = (string) config('shop.bank_transfer.bank_code', 'MB');
        $accountNo = (string) config('shop.bank_transfer.account_no', '0901234567');
        $accountName = (string) config('shop.bank_transfer.account_name', 'SNEAKERHUB VN');
        $amount = (int) $this->total_amount;
        $addInfo = "Thanh toan {$this->order_code}";

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            $bankCode,
            $accountNo,
            $amount,
            rawurlencode($addInfo),
            rawurlencode($accountName)
        );
    }
}
