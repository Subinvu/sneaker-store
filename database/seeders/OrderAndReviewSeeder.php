<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderAndReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::count() > 0) {
            return;
        }

        $customers = User::where('role', 'customer')->get();
        $variants = SneakerVariant::with(['sneaker', 'color', 'size'])->where('stock', '>', 0)->get();
        $coupon10 = Coupon::where('code', 'SNEAKER10')->first();

        if ($customers->isEmpty() || $variants->count() < 6) {
            return;
        }

        $sampleOrders = [
            [
                'customer_index' => 0,
                'days_ago' => 7,
                'order_status' => 'completed',
                'payment_method' => 'cod',
                'payment_status' => 'paid',
                'province' => 'Thành phố Hồ Chí Minh',
                'district' => null,
                'ward' => 'Phường Chợ Quán',
                'address_detail' => '256 Nguyễn Văn Cừ',
                'use_coupon' => true,
                'variant_offsets' => [0, 8],
            ],
            [
                'customer_index' => 1,
                'days_ago' => 5,
                'order_status' => 'completed',
                'payment_method' => 'cod',
                'payment_status' => 'paid',
                'province' => 'Thành phố Hồ Chí Minh',
                'district' => null,
                'ward' => 'Phường Xuân Hòa',
                'address_detail' => '88 Cách Mạng Tháng 8',
                'use_coupon' => false,
                'variant_offsets' => [14],
            ],
            [
                'customer_index' => 2,
                'days_ago' => 3,
                'order_status' => 'completed',
                'payment_method' => 'cod',
                'payment_status' => 'paid',
                'province' => 'Thành phố Hồ Chí Minh',
                'district' => null,
                'ward' => 'Phường Thủ Đức',
                'address_detail' => '12 Võ Văn Ngân',
                'use_coupon' => true,
                'variant_offsets' => [20, 26],
            ],
            [
                'customer_index' => 3,
                'days_ago' => 2,
                'order_status' => 'shipping',
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'province' => 'Thành phố Hồ Chí Minh',
                'district' => null,
                'ward' => 'Phường Phú Nhuận',
                'address_detail' => '45 Phan Xích Long',
                'use_coupon' => false,
                'variant_offsets' => [32],
            ],
            [
                'customer_index' => 0,
                'days_ago' => 1,
                'order_status' => 'pending',
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'province' => 'Thành phố Hồ Chí Minh',
                'district' => null,
                'ward' => 'Phường Tây Thạnh',
                'address_detail' => '140 Lê Trọng Tấn',
                'use_coupon' => false,
                'variant_offsets' => [4],
            ],
            [
                'customer_index' => 1,
                'days_ago' => 1,
                'order_status' => 'cancelled',
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'province' => 'Thành phố Hà Nội',
                'district' => null,
                'ward' => 'Phường Cầu Giấy',
                'address_detail' => '102 Xuân Thủy',
                'use_coupon' => false,
                'variant_offsets' => [10],
            ],
        ];

        $completedOrders = [];

        foreach ($sampleOrders as $idx => $spec) {
            $customer = $customers[$spec['customer_index'] % $customers->count()];
            $createdAt = now()->subDays($spec['days_ago']);
            $subtotal = 0;
            $pickedVariants = [];

            foreach ($spec['variant_offsets'] as $offset) {
                $variant = $variants[$offset % $variants->count()];
                $qty = ($idx === 0 && count($pickedVariants) === 0) ? 2 : 1;
                $unitPrice = $variant->final_price;
                $subtotal += $unitPrice * $qty;
                $pickedVariants[] = [$variant, $qty, $unitPrice];
            }

            $coupon = ($spec['use_coupon'] && $coupon10) ? $coupon10 : null;
            $discount = $coupon ? $coupon->calculateDiscount($subtotal) : 0;
            $shippingFee = $subtotal >= 2000000 ? 0 : 35000;
            $totalAmount = max(0, $subtotal - $discount + $shippingFee);

            $isShippedOrDone = in_array($spec['order_status'], ['shipping', 'completed'], true);
            $isConfirmedOrBeyond = in_array($spec['order_status'], ['confirmed', 'shipping', 'completed'], true);
            $carrierKeys = ['ghn', 'ghtk', 'viettel_post', 'ghn'];
            $carrierKey = $isShippedOrDone ? $carrierKeys[$idx % count($carrierKeys)] : null;
            $carrierPrefix = $carrierKey ? Order::SHIPPING_CARRIERS[$carrierKey]['prefix'] : null;

            $order = Order::create([
                'order_code' => 'SNK-' . $createdAt->format('Ymd') . '-' . str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                'user_id' => $customer->id,
                'coupon_id' => $coupon?->id,
                'coupon_code_snapshot' => $coupon?->code,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone ?? '0909000111',
                'customer_email' => $customer->email,
                'province' => $spec['province'],
                'district' => $spec['district'],
                'ward' => $spec['ward'],
                'address_detail' => $spec['address_detail'],
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'shipping_fee' => $shippingFee,
                'total_amount' => $totalAmount,
                'payment_method' => $spec['payment_method'],
                'payment_status' => $spec['payment_status'],
                'order_status' => $spec['order_status'],
                'shipping_carrier' => $carrierKey,
                'tracking_code' => $carrierPrefix
                    ? sprintf('%s-%s-%04d', $carrierPrefix, $createdAt->format('Ymd'), $idx + 1)
                    : null,
                'confirmed_at' => $isConfirmedOrBeyond ? $createdAt->copy()->addHours(2) : null,
                'shipped_at' => $isShippedOrDone ? $createdAt->copy()->addHours(6) : null,
                'completed_at' => $spec['order_status'] === 'completed' ? $createdAt->copy()->addDays(2) : null,
                'completion_source' => $spec['order_status'] === 'completed'
                    ? ($idx === 0 ? 'carrier_webhook' : 'admin_reconciled')
                    : null,
                'note' => $spec['order_status'] === 'pending' ? 'Giao giờ hành chính giúp mình.' : null,
                'cancelled_reason' => $spec['order_status'] === 'cancelled' ? 'Khách đổi ý chọn size khác.' : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($pickedVariants as [$variant, $qty, $unitPrice]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'sneaker_id' => $variant->sneaker_id,
                    'variant_id' => $variant->id,
                    'sneaker_name_snapshot' => $variant->sneaker->name,
                    'sku_snapshot' => $variant->sku,
                    'color_snapshot' => $variant->color->name,
                    'size_snapshot' => $variant->size->eu_size,
                    'thumbnail_snapshot' => $variant->sneaker->thumbnail_path,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $unitPrice * $qty,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            if ($spec['order_status'] === 'completed') {
                $completedOrders[] = $order->load('items');
            }
        }

        // Seed Verified Purchase Reviews cho các đơn đã hoàn thành
        $comments = [
            ['rating' => 5, 'fit' => 'true_to_size', 'comment' => 'Giày chính hãng, da rất mềm và form đứng cực đẹp. Giao hàng siêu nhanh!'],
            ['rating' => 5, 'fit' => 'true_to_size', 'comment' => 'Đóng gói double-box cẩn thận, mang đi học cả ngày rất êm chân.'],
            ['rating' => 4, 'fit' => 'runs_small', 'comment' => 'Phối màu ngoài đời đẹp hơn ảnh, chân hơi bè nên lấy nhỉnh hơn 0.5 size sẽ thoải mái nhất.'],
            ['rating' => 5, 'fit' => 'true_to_size', 'comment' => 'Đúng chuẩn hàng authentic, tư vấn size rất nhiệt tình. Sẽ ủng hộ tiếp!'],
        ];

        $cIdx = 0;
        foreach ($completedOrders as $order) {
            foreach ($order->items as $item) {
                $tpl = $comments[$cIdx % count($comments)];
                Review::updateOrCreate(
                    [
                        'user_id' => $order->user_id,
                        'sneaker_id' => $item->sneaker_id,
                    ],
                    [
                        'order_id' => $order->id,
                        'rating' => $tpl['rating'],
                        'fit_feedback' => $tpl['fit'],
                        'comment' => $tpl['comment'],
                        'is_approved' => true,
                    ]
                );
                $cIdx++;
            }
        }

        // Seed Wishlists (N-N Pivot)
        $featuredSneakers = Sneaker::where('is_featured', true)->pluck('id')->all();
        foreach ($customers->take(3) as $idx => $customer) {
            $pick = array_slice($featuredSneakers, $idx, 3);
            if ($pick !== []) {
                $customer->wishlistSneakers()->syncWithoutDetaching($pick);
            }
        }
    }
}
