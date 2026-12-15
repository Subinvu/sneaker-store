<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    /**
     * @var array<string, array{label: string, prefix: string}>
     */
    public const SHIPPING_CARRIERS = [
        'ghn' => ['label' => 'Giao Hàng Nhanh (GHN)', 'prefix' => 'GHN'],
        'ghtk' => ['label' => 'Giao Hàng Tiết Kiệm (GHTK)', 'prefix' => 'GHTK'],
        'viettel_post' => ['label' => 'Viettel Post', 'prefix' => 'VTP'],
        'jt_express' => ['label' => 'J&T Express', 'prefix' => 'JTE'],
        'internal' => ['label' => 'Giao hàng nội bộ SneakerHub', 'prefix' => 'SNKSHIP'],
    ];

    /**
     * @var array<string, string>
     */
    public const COMPLETION_SOURCES = [
        'carrier_webhook' => 'Xác nhận tự động từ đơn vị vận chuyển',
        'auto_scheduler' => 'Tự động hoàn tất sau thời hạn giao hàng',
        'admin_reconciled' => 'Đối soát giao hàng & COD bởi quản trị viên',
    ];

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
        'shipping_carrier',
        'tracking_code',
        'confirmed_at',
        'shipped_at',
        'completed_at',
        'completion_source',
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
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function getShippingCarrierLabelAttribute(): ?string
    {
        if (! $this->shipping_carrier) {
            return null;
        }

        return self::SHIPPING_CARRIERS[$this->shipping_carrier]['label'] ?? $this->shipping_carrier;
    }

    public function getCompletionSourceLabelAttribute(): ?string
    {
        if (! $this->completion_source) {
            return null;
        }

        return self::COMPLETION_SOURCES[$this->completion_source] ?? $this->completion_source;
    }
}
