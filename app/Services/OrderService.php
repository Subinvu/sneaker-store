<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(private readonly CartService $cartService) {}

    /**
     * Danh sách trạng thái kế tiếp hợp lệ theo Order State Machine (Mục 5.1 TEAM_GUIDE).
     *
     * @return list<string>
     */
    public static function allowedNextStatuses(string $currentStatus): array
    {
        return match ($currentStatus) {
            'pending' => ['pending', 'confirmed', 'cancelled'],
            'confirmed' => ['confirmed', 'shipping', 'cancelled'],
            'shipping' => ['shipping', 'completed'],
            'completed' => ['completed'],
            'cancelled' => ['cancelled'],
            default => [$currentStatus],
        };
    }

    /**
     * Đặt hàng nguyên tử: khóa tồn kho (lockForUpdate), kiểm tra lại tồn & voucher,
     * tạo Order + OrderItem snapshot, trừ kho, tăng lượt dùng coupon và xóa session giỏ hàng.
     *
     * @param  array<string, mixed>  $payload
     */
    public function placeOrder(User $user, array $payload): Order
    {
        $cartItems = $this->cartService->getItems();
        if ($cartItems === []) {
            throw new RuntimeException('Giỏ hàng của bạn đang trống.');
        }

        $couponCode = session()->get('coupon_code');

        $order = DB::transaction(function () use ($user, $payload, $cartItems, $couponCode): Order {
            // Sắp xếp variant_id tăng dần trước khi lockForUpdate để tránh deadlock
            $sortedKeys = array_keys($cartItems);
            sort($sortedKeys, SORT_NUMERIC);

            $linePayloads = [];
            $subtotal = 0;

            foreach ($sortedKeys as $key) {
                $qty = max(1, (int) $cartItems[$key]['quantity']);

                $variant = SneakerVariant::with(['sneaker', 'color', 'size'])
                    ->where('id', (int) $key)
                    ->lockForUpdate()
                    ->first();

                if (! $variant || ! $variant->is_active || ! $variant->sneaker || $variant->sneaker->status !== 'active') {
                    throw new RuntimeException('Một sản phẩm trong giỏ hàng hiện không còn kinh doanh.');
                }

                if ($variant->stock < $qty) {
                    $sizeLabel = $variant->size->eu_size ?? '-';
                    throw new RuntimeException(
                        "Sản phẩm {$variant->sneaker->name} (Size EU {$sizeLabel}) chỉ còn {$variant->stock} đôi trong kho."
                    );
                }

                $unitPrice = $variant->final_price;
                $lineTotal = $unitPrice * $qty;
                $subtotal += $lineTotal;

                $linePayloads[] = [
                    'variant' => $variant,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            // Kiểm tra lại Coupon lần 2 bên trong transaction (chống vượt usage_limit khi đặt đồng thời)
            $coupon = null;
            $discountAmount = 0;
            if ($couponCode) {
                $lockedCoupon = Coupon::where('code', strtoupper(trim((string) $couponCode)))
                    ->lockForUpdate()
                    ->first();

                if ($lockedCoupon && $lockedCoupon->isValidForAmount($subtotal)) {
                    $coupon = $lockedCoupon;
                    $discountAmount = $coupon->calculateDiscount($subtotal);
                }
            }

            $shippingFee = $subtotal >= CartService::FREE_SHIPPING_THRESHOLD
                ? 0
                : CartService::DEFAULT_SHIPPING_FEE;
            $totalAmount = max(0, $subtotal - $discountAmount + $shippingFee);

            $order = Order::create([
                'order_code' => $this->generateUniqueOrderCode(),
                'user_id' => $user->id,
                'coupon_id' => $coupon?->id,
                'coupon_code_snapshot' => $coupon?->code,
                'customer_name' => $payload['customer_name'],
                'customer_phone' => $payload['customer_phone'],
                'customer_email' => $payload['customer_email'] ?? $user->email,
                'province' => $payload['province'],
                'district' => $payload['district'] ?? null,
                'ward' => $payload['ward'],
                'address_detail' => $payload['address_detail'],
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_fee' => $shippingFee,
                'total_amount' => $totalAmount,
                'payment_method' => $payload['payment_method'],
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
                'note' => $payload['note'] ?? null,
            ]);

            foreach ($linePayloads as $line) {
                /** @var SneakerVariant $variant */
                $variant = $line['variant'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'sneaker_id' => $variant->sneaker_id,
                    'variant_id' => $variant->id,
                    'sneaker_name_snapshot' => $variant->sneaker->name,
                    'sku_snapshot' => $variant->sku,
                    'color_snapshot' => $variant->color->name ?? 'Mặc định',
                    'size_snapshot' => $variant->size->eu_size ?? '-',
                    'thumbnail_snapshot' => $variant->sneaker->thumbnail_path,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                $variant->decrement('stock', $line['quantity']);
            }

            if ($coupon) {
                $coupon->increment('used_count');
            }

            return $order;
        });

        $this->cartService->clear();

        return $order;
    }

    /**
     * Hủy đơn hàng & hoàn lại tồn kho ĐÚNG 1 LẦN (chống double-restock).
     */
    public function cancelOrder(Order $order, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $reason): Order {
            $locked = Order::where('id', $order->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            if ($locked->order_status === 'cancelled') {
                return $locked;
            }

            if (! in_array($locked->order_status, ['pending', 'confirmed'], true)) {
                throw new RuntimeException('Không thể hủy đơn hàng ở trạng thái hiện tại.');
            }

            foreach ($locked->items as $item) {
                if ($item->variant_id) {
                    SneakerVariant::where('id', $item->variant_id)
                        ->increment('stock', $item->quantity);
                }
            }

            $locked->update([
                'order_status' => 'cancelled',
                'payment_status' => $locked->payment_status === 'paid' ? 'refunded' : $locked->payment_status,
                'cancelled_reason' => $reason ?: $locked->cancelled_reason,
            ]);

            return $locked->fresh('items');
        });
    }

    /**
     * Admin cập nhật đơn hàng tuân thủ State Machine & đồng bộ thanh toán COD.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateByAdmin(Order $order, array $data): Order
    {
        $newStatus = $data['order_status'];
        $allowed = self::allowedNextStatuses($order->order_status);

        if (! in_array($newStatus, $allowed, true)) {
            throw new RuntimeException('Không được phép chuyển sang trạng thái đơn hàng này.');
        }

        if ($newStatus === 'cancelled') {
            $updated = $this->cancelOrder($order, $data['cancelled_reason'] ?? 'Quản trị viên hủy đơn hàng.');
            if (array_key_exists('tracking_code', $data) && filled($data['tracking_code'])) {
                $updated->update(['tracking_code' => $data['tracking_code']]);
            }

            return $updated;
        }

        $paymentStatus = $data['payment_status'] ?? $order->payment_status;

        // Quy tắc nghiệp vụ 5.1: Đơn COD khi chuyển completed -> tự động payment_status = paid
        if ($order->payment_method === 'cod' && $newStatus === 'completed') {
            $paymentStatus = 'paid';
        }

        $order->update([
            'order_status' => $newStatus,
            'payment_status' => $paymentStatus,
            'tracking_code' => $data['tracking_code'] ?? $order->tracking_code,
        ]);

        return $order->fresh();
    }

    private function generateUniqueOrderCode(): string
    {
        $prefix = 'SNK-' . now()->format('Ymd') . '-';
        $seq = Order::whereDate('created_at', today())->count() + 1;

        do {
            $code = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}
