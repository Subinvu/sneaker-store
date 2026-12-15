<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ShippingCarrierService $shippingCarrierService
    ) {}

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
                        "Sản phẩm {$variant->sneaker->name} (Size EU {$sizeLabel}) hiện chỉ còn {$variant->stock} đôi."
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

            // Kiểm tra lại Coupon lần 2 bên trong transaction (chống vượt usage_limit & không âm thầm tính giá gốc)
            $coupon = null;
            $discountAmount = 0;
            if ($couponCode) {
                $normalizedCode = strtoupper(trim((string) $couponCode));
                $lockedCoupon = Coupon::where('code', $normalizedCode)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedCoupon || ! $lockedCoupon->isValidForAmount($subtotal)) {
                    session()->forget('coupon_code');
                    throw new RuntimeException(
                        "Mã giảm giá {$normalizedCode} không còn hiệu lực hoặc đã hết lượt sử dụng. Vui lòng kiểm tra lại giỏ hàng."
                    );
                }

                $coupon = $lockedCoupon;
                $discountAmount = $coupon->calculateDiscount($subtotal);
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

            $affectedSneakerIds = [];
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
                $affectedSneakerIds[$variant->sneaker_id] = true;
            }

            foreach (array_keys($affectedSneakerIds) as $sneakerId) {
                $remainingStock = (int) SneakerVariant::where('sneaker_id', $sneakerId)
                    ->where('is_active', true)
                    ->sum('stock');

                if ($remainingStock <= 0) {
                    Sneaker::where('id', $sneakerId)
                        ->where('status', 'active')
                        ->update(['status' => 'out_of_stock']);
                }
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

            $restoredSneakerIds = [];
            foreach ($locked->items as $item) {
                if ($item->variant_id) {
                    SneakerVariant::where('id', $item->variant_id)
                        ->increment('stock', $item->quantity);
                }
                if ($item->sneaker_id) {
                    $restoredSneakerIds[$item->sneaker_id] = true;
                }
            }

            foreach (array_keys($restoredSneakerIds) as $sneakerId) {
                $totalStock = (int) SneakerVariant::where('sneaker_id', $sneakerId)
                    ->where('is_active', true)
                    ->sum('stock');

                if ($totalStock > 0) {
                    Sneaker::where('id', $sneakerId)
                        ->where('status', 'out_of_stock')
                        ->update(['status' => 'active']);
                }
            }

            // Hoàn lại lượt sử dụng mã giảm giá đúng 1 lần khi đơn bị hủy
            if ($locked->coupon_id) {
                Coupon::where('id', $locked->coupon_id)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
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
     * Admin cập nhật đơn hàng tuân thủ State Machine, tự sinh mã vận đơn theo hãng
     * và yêu cầu đối soát COD khi chốt hoàn thành.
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
            return $this->cancelOrder($order, $data['cancelled_reason'] ?? 'Quản trị viên hủy đơn hàng.');
        }

        $paymentStatus = $data['payment_status'] ?? $order->payment_status;

        if ($paymentStatus === 'refunded') {
            throw new RuntimeException('Chỉ có thể chuyển sang Đã hoàn tiền khi đơn hàng đã bị hủy.');
        }

        if ($order->order_status === 'completed' && $order->payment_status === 'paid' && $paymentStatus === 'unpaid') {
            throw new RuntimeException('Không thể chuyển đơn hàng đã hoàn thành về trạng thái Chưa thanh toán.');
        }

        $updates = [
            'order_status' => $newStatus,
            'payment_status' => $paymentStatus,
        ];

        // 1. Chuyển sang Đã xác nhận -> ghi mốc confirmed_at
        if ($newStatus === 'confirmed' && ! $order->confirmed_at) {
            $updates['confirmed_at'] = now();
        }

        // 2. Chuyển sang Đang giao hàng -> bắt buộc đơn vị vận chuyển & tự sinh mã vận đơn duy nhất
        if ($newStatus === 'shipping') {
            $carrier = (string) ($data['shipping_carrier'] ?? $order->shipping_carrier ?? '');
            if ($carrier === '' || ! array_key_exists($carrier, Order::SHIPPING_CARRIERS)) {
                throw new RuntimeException('Vui lòng chọn đơn vị vận chuyển trước khi bàn giao giao hàng.');
            }

            $updates['shipping_carrier'] = $carrier;
            $updates['tracking_code'] = $order->tracking_code
                ?: $this->shippingCarrierService->createShipment($order, $carrier);
            $updates['confirmed_at'] = $order->confirmed_at ?? now();
            $updates['shipped_at'] = $order->shipped_at ?? now();
        }

        // 3. Chuyển sang Hoàn thành -> bắt buộc đã có vận đơn & tick đối soát COD
        if ($newStatus === 'completed' && $order->order_status !== 'completed') {
            if (! $order->tracking_code) {
                throw new RuntimeException('Đơn hàng chưa có mã vận đơn, không thể chốt hoàn thành.');
            }

            if (empty($data['cod_reconciled'])) {
                throw new RuntimeException('Vui lòng xác nhận đã đối soát giao thành công và thu đủ tiền COD.');
            }

            if ($order->payment_method === 'cod') {
                $updates['payment_status'] = 'paid';
            }

            $updates['completed_at'] = now();
            $updates['completion_source'] = 'admin_reconciled';
        } elseif ($order->payment_method === 'cod' && $newStatus === 'completed') {
            $updates['payment_status'] = 'paid';
        }

        $order->update($updates);

        return $order->fresh();
    }

    /**
     * Hoàn thành đơn hàng tự động từ Webhook đơn vị vận chuyển (idempotent + lockForUpdate).
     *
     * @return array{order: Order, already_completed: bool}
     */
    public function completeByCarrierWebhook(string $trackingCode): array
    {
        $normalized = trim($trackingCode);

        return DB::transaction(function () use ($normalized): array {
            $locked = Order::where('tracking_code', $normalized)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                throw new RuntimeException("Không tìm thấy đơn hàng với mã vận đơn {$normalized}.");
            }

            if ($locked->order_status === 'completed') {
                return ['order' => $locked, 'already_completed' => true];
            }

            if ($locked->order_status !== 'shipping') {
                throw new RuntimeException('Chỉ có thể xác nhận giao thành công cho đơn hàng đang ở trạng thái Đang giao hàng.');
            }

            $locked->update([
                'order_status' => 'completed',
                'payment_status' => 'paid',
                'completed_at' => now(),
                'completion_source' => 'carrier_webhook',
            ]);

            return ['order' => $locked->fresh(), 'already_completed' => false];
        });
    }

    /**
     * Tự động hoàn tất các đơn hàng đang giao đã quá thời hạn giao hàng (chạy qua Laravel Scheduler).
     */
    public function autoCompleteShippedOrders(int $days): int
    {
        $cutoff = now()->subDays(max(0, $days));

        $candidateIds = Order::where('order_status', 'shipping')
            ->whereNotNull('tracking_code')
            ->where(function ($q) use ($cutoff) {
                $q->where('shipped_at', '<=', $cutoff)
                    ->orWhere(function ($sub) use ($cutoff) {
                        $sub->whereNull('shipped_at')
                            ->where('updated_at', '<=', $cutoff);
                    });
            })
            ->pluck('id');

        $completedCount = 0;

        foreach ($candidateIds as $orderId) {
            DB::transaction(function () use ($orderId, &$completedCount): void {
                $locked = Order::where('id', $orderId)
                    ->lockForUpdate()
                    ->first();

                if (! $locked || $locked->order_status !== 'shipping' || ! $locked->tracking_code) {
                    return;
                }

                $locked->update([
                    'order_status' => 'completed',
                    'payment_status' => 'paid',
                    'completed_at' => now(),
                    'completion_source' => 'auto_scheduler',
                ]);

                $completedCount++;
            });
        }

        return $completedCount;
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
