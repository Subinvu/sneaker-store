<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\SneakerVariant;

class CartService
{
    public const FREE_SHIPPING_THRESHOLD = 2000000;

    public const DEFAULT_SHIPPING_FEE = 35000;

    public const MAX_QTY_PER_ITEM = 10;

    /**
     * Trả về giỏ hàng đã đồng bộ giá mới nhất và tồn kho thực tế từ DB.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getItems(): array
    {
        $cart = session()->get('cart', []);
        if ($cart === []) {
            return [];
        }

        $variantIds = array_map('intval', array_keys($cart));
        $variants = SneakerVariant::with(['sneaker', 'color', 'size'])
            ->whereIn('id', $variantIds)
            ->get()
            ->keyBy('id');

        $synced = [];
        foreach ($cart as $key => $row) {
            $variant = $variants->get((int) $key);
            if (
                ! $variant
                || ! $variant->is_active
                || ! $variant->sneaker
                || ! in_array($variant->sneaker->status, ['active', 'out_of_stock'], true)
            ) {
                continue;
            }

            $qty = max(1, (int) ($row['quantity'] ?? 1));
            $availableStock = $variant->sneaker->status === 'out_of_stock' ? 0 : (int) $variant->stock;

            $synced[(string) $variant->id] = [
                'variant_id' => $variant->id,
                'sneaker_id' => $variant->sneaker_id,
                'slug' => $variant->sneaker->slug,
                'name' => $variant->sneaker->name,
                'sku' => $variant->sku,
                'color' => $variant->color->name ?? 'Mặc định',
                'size' => $variant->size->eu_size ?? '-',
                'price' => $variant->final_price,
                'thumb_url' => $variant->sneaker->thumb_url,
                'quantity' => $qty,
                'stock' => $availableStock,
                'stock_issue' => $availableStock <= 0 || $qty > $availableStock,
            ];
        }

        session()->put('cart', $synced);

        return $synced;
    }

    /**
     * Tính toàn bộ số liệu tóm tắt giỏ hàng (dùng chung cho Cart, AJAX & Checkout).
     *
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        $items = $this->getItems();
        $cartCount = 0;
        $subtotal = 0;
        $hasStockIssue = false;

        foreach ($items as $item) {
            $cartCount += (int) $item['quantity'];
            $subtotal += (int) $item['price'] * (int) $item['quantity'];
            if (! empty($item['stock_issue'])) {
                $hasStockIssue = true;
            }
        }

        $couponCode = session()->get('coupon_code');
        $coupon = null;
        $discountAmount = 0;
        $couponError = null;

        if ($couponCode && $subtotal > 0) {
            $check = $this->validateCoupon($couponCode, $subtotal);
            if ($check['valid']) {
                $coupon = $check['coupon'];
                $discountAmount = $coupon->calculateDiscount($subtotal);
            } else {
                $couponError = $check['message'];
                session()->forget('coupon_code');
                $couponCode = null;
            }
        } elseif ($subtotal === 0 && $couponCode) {
            session()->forget('coupon_code');
            $couponCode = null;
        }

        $shippingFee = ($subtotal === 0 || $subtotal >= self::FREE_SHIPPING_THRESHOLD)
            ? 0
            : self::DEFAULT_SHIPPING_FEE;

        $total = max(0, $subtotal - $discountAmount + $shippingFee);

        return [
            'items' => $items,
            'cart_count' => $cartCount,
            'subtotal' => $subtotal,
            'coupon' => $coupon,
            'coupon_code' => $coupon?->code,
            'coupon_error' => $couponError,
            'discount' => $discountAmount,
            'shipping_fee' => $shippingFee,
            'total' => $total,
            'has_stock_issue' => $hasStockIssue,
            'free_shipping_remaining' => $subtotal > 0 ? max(0, self::FREE_SHIPPING_THRESHOLD - $subtotal) : self::FREE_SHIPPING_THRESHOLD,
        ];
    }

    /**
     * Kiểm tra các điều kiện hợp lệ của mã giảm giá (bao gồm giới hạn 1 lần/tài khoản) kèm thông báo tiếng Việt.
     *
     * @return array{valid: bool, coupon: ?Coupon, message: string}
     */
    public function validateCoupon(string $rawCode, int $subtotal, ?int $userId = null): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return ['valid' => false, 'coupon' => null, 'message' => 'Vui lòng nhập mã giảm giá.'];
        }

        $coupon = Coupon::where('code', $code)->first();
        if (! $coupon) {
            return ['valid' => false, 'coupon' => null, 'message' => 'Mã giảm giá không tồn tại.'];
        }

        if (! $coupon->is_active) {
            return ['valid' => false, 'coupon' => null, 'message' => 'Mã giảm giá hiện đang tạm khóa.'];
        }

        $now = now();
        if ($coupon->starts_at && $now->lt($coupon->starts_at)) {
            return ['valid' => false, 'coupon' => null, 'message' => 'Mã giảm giá chưa đến thời gian áp dụng.'];
        }

        if ($coupon->expires_at && $now->gt($coupon->expires_at)) {
            return ['valid' => false, 'coupon' => null, 'message' => 'Mã giảm giá đã hết hạn sử dụng.'];
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return ['valid' => false, 'coupon' => null, 'message' => 'Mã giảm giá đã hết lượt sử dụng.'];
        }

        $resolvedUserId = $userId ?? auth()->id();
        if ($coupon->hasBeenUsedBy($resolvedUserId)) {
            return ['valid' => false, 'coupon' => null, 'message' => "Bạn đã sử dụng mã giảm giá {$coupon->code} trước đó."];
        }

        if ($subtotal < (int) $coupon->min_order_amount) {
            $minFormatted = number_format((int) $coupon->min_order_amount, 0, ',', '.');

            return [
                'valid' => false,
                'coupon' => null,
                'message' => "Đơn hàng tối thiểu {$minFormatted} ₫ để áp dụng mã {$coupon->code}.",
            ];
        }

        return ['valid' => true, 'coupon' => $coupon, 'message' => "Áp dụng mã {$coupon->code} thành công."];
    }

    public function clear(): void
    {
        session()->forget(['cart', 'coupon_code']);
    }
}
