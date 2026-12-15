<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopAndAdminOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private User $otherCustomer;
    private SneakerVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->customer = User::factory()->create([
            'name' => 'Nguyễn Minh Khang',
            'email' => 'khang@example.com',
            'phone' => '0909123456',
            'role' => 'customer',
        ]);
        $this->otherCustomer = User::factory()->create([
            'name' => 'Trần Thị B',
            'email' => 'tranb@example.com',
            'role' => 'customer',
        ]);

        $brand = Brand::factory()->create(['name' => 'Nike', 'slug' => 'nike']);
        $category = Category::factory()->create(['name' => 'Lifestyle', 'slug' => 'lifestyle']);

        $sneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Nike Air Force 1 07',
            'slug' => 'nike-air-force-1-07',
            'price' => 1500000,
            'sale_price' => null,
            'status' => 'active',
        ]);

        $color = Color::create([
            'name' => 'Trắng',
            'slug' => 'trang',
            'hex_code' => '#FFFFFF',
        ]);

        $size = Size::create([
            'eu_size' => '42',
            'us_size' => '8.5',
            'uk_size' => '7.5',
            'foot_length_cm' => 26.5,
            'sort_order' => 42,
        ]);

        $this->variant = SneakerVariant::create([
            'sneaker_id' => $sneaker->id,
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'NK-AF1-WHT-42',
            'price_override' => null,
            'stock' => 5,
            'is_active' => true,
        ]);
    }

    public function test_cart_ajax_add_update_remove_and_stock_validation(): void
    {
        $this->get(route('shop.cart.index'))->assertOk();

        // Thêm 1 đôi (1.500.000 đ < 2.000.000 đ -> phí ship 35.000 đ)
        $this->postJson(route('shop.cart.add'), [
            'variant_id' => $this->variant->id,
            'quantity' => 1,
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'cart_count' => 1,
                'subtotal' => 1500000,
                'discount' => 0,
                'shipping_fee' => 35000,
                'total' => 1535000,
            ]);

        // Thêm vượt tồn kho (hiện có 1 + thêm 5 = 6 > stock 5) -> 422
        $this->postJson(route('shop.cart.add'), [
            'variant_id' => $this->variant->id,
            'quantity' => 5,
        ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Cập nhật lên 2 đôi (3.000.000 đ >= 2.000.000 đ -> miễn phí ship)
        $this->patchJson(route('shop.cart.update'), [
            'variant_id' => $this->variant->id,
            'quantity' => 2,
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'cart_count' => 2,
                'subtotal' => 3000000,
                'shipping_fee' => 0,
                'total' => 3000000,
                'line_total' => 3000000,
            ]);

        // Cập nhật quantity = 0 -> tự động xóa khỏi giỏ
        $this->patchJson(route('shop.cart.update'), [
            'variant_id' => $this->variant->id,
            'quantity' => 0,
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'cart_count' => 0,
                'subtotal' => 0,
                'total' => 0,
            ]);

        // Thêm lại và xóa bằng DELETE /cart/remove/{key}
        $this->postJson(route('shop.cart.add'), [
            'variant_id' => $this->variant->id,
            'quantity' => 1,
        ])->assertOk();

        $this->deleteJson(route('shop.cart.remove', $this->variant->id))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'cart_count' => 0,
                'subtotal' => 0,
            ]);
    }

    public function test_cart_coupon_apply_validation_and_remove(): void
    {
        Coupon::create([
            'code' => 'SNEAKER10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 2000000,
            'max_discount_amount' => 250000,
            'usage_limit' => 50,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(10),
            'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'EXPIRED20',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'min_order_amount' => 0,
            'starts_at' => now()->subDays(10),
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        // Thêm 1 đôi (1.500.000 đ) -> chưa đủ điều kiện tối thiểu 2.000.000 đ
        $this->postJson(route('shop.cart.add'), [
            'variant_id' => $this->variant->id,
            'quantity' => 1,
        ])->assertOk();

        $this->postJson(route('shop.cart.coupon'), ['code' => 'SNEAKER10'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Mã hết hạn -> 422
        $this->postJson(route('shop.cart.coupon'), ['code' => 'EXPIRED20'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Tăng lên 2 đôi (3.000.000 đ) -> SNEAKER10 giảm 10% = 300k nhưng trần 250k
        $this->patchJson(route('shop.cart.update'), [
            'variant_id' => $this->variant->id,
            'quantity' => 2,
        ])->assertOk();

        $this->postJson(route('shop.cart.coupon'), ['code' => ' sneaker10 '])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'subtotal' => 3000000,
                'discount' => 250000,
                'shipping_fee' => 0,
                'total' => 2750000,
                'coupon_code' => 'SNEAKER10',
            ]);

        // Gỡ mã giảm giá
        $this->deleteJson(route('shop.cart.coupon.remove'))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'discount' => 0,
                'total' => 3000000,
                'coupon_code' => null,
            ]);
    }

    public function test_location_api_proxy_caches_responses_and_falls_back_gracefully(): void
    {
        Cache::flush();

        Http::fake([
            'https://provinces.open-api.vn/api/v2/p/' => Http::response([
                ['code' => 79, 'name' => 'Thành phố Hồ Chí Minh'],
                ['code' => 1, 'name' => 'Thành phố Hà Nội'],
            ], 200),
            'https://provinces.open-api.vn/api/v2/p/79*' => Http::response([
                'code' => 79,
                'name' => 'Thành phố Hồ Chí Minh',
                'wards' => [
                    ['code' => 27010, 'name' => 'Phường Tây Thạnh'],
                ],
            ], 200),
            'https://provinces.open-api.vn/api/v2/p/1*' => Http::response([], 500),
        ]);

        // Lần 1 gọi provinces v2 -> gọi HTTP thật và lưu Cache
        $this->getJson(route('api.locations.provinces'))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['code' => 79, 'name' => 'Thành phố Hồ Chí Minh']);

        // Lần 2 gọi provinces v2 -> lấy từ Cache, không phát sinh HTTP call mới
        $this->getJson(route('api.locations.provinces'))
            ->assertOk()
            ->assertJsonCount(2);

        Http::assertSentCount(1);

        // Wards trực thuộc Tỉnh/TP (mô hình 2 cấp mới)
        $this->getJson(route('api.locations.wards', 79))
            ->assertOk()
            ->assertJsonFragment(['code' => 27010, 'name' => 'Phường Tây Thạnh']);

        // Khi API ngoài trả 500 -> tự động dùng snapshot JSON v2 nội bộ (không lỗi 500 và vẫn có danh sách Phường/Xã)
        $fallbackRes = $this->getJson(route('api.locations.wards', 1))->assertOk();
        $this->assertNotEmpty($fallbackRes->json());
    }

    public function test_checkout_cod_creates_order_snapshots_decrements_stock_and_rejects_online_payment(): void
    {
        // Guest vào /checkout -> redirect login
        $this->get(route('shop.checkout.index'))->assertRedirect(route('login'));

        // Customer giỏ trống vào /checkout -> redirect /cart
        $this->actingAs($this->customer)
            ->get(route('shop.checkout.index'))
            ->assertRedirect(route('shop.cart.index'));

        $coupon = Coupon::create([
            'code' => 'VIP200K',
            'discount_type' => 'fixed',
            'discount_value' => 200000,
            'min_order_amount' => 2000000,
            'usage_limit' => 10,
            'used_count' => 0,
            'is_active' => true,
        ]);

        // Thêm 2 đôi + áp mã giảm giá
        $this->actingAs($this->customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $this->variant->id,
                'quantity' => 2,
            ])->assertOk();

        $this->actingAs($this->customer)
            ->postJson(route('shop.cart.coupon'), ['code' => 'VIP200K'])
            ->assertOk();

        $this->actingAs($this->customer)
            ->get(route('shop.checkout.index'))
            ->assertOk()
            ->assertSee('Nike Air Force 1 07')
            ->assertSee('Thanh toán khi nhận hàng (COD)')
            ->assertDontSee('VietQR')
            ->assertDontSee('Nhập tay địa chỉ');

        // Chặn phương thức thanh toán trực tuyến (chỉ hỗ trợ COD)
        $this->actingAs($this->customer)->post(route('shop.checkout.store'), [
            'customer_name' => 'Nguyễn Minh Khang',
            'customer_phone' => '0909123456',
            'customer_email' => 'khang@example.com',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'payment_method' => 'bank_transfer',
        ])->assertSessionHasErrors('payment_method');

        // Đặt hàng COD (địa chỉ 2 cấp mới, không cần district)
        $response = $this->actingAs($this->customer)->post(route('shop.checkout.store'), [
            'customer_name' => 'Nguyễn Minh Khang',
            'customer_phone' => '0909123456',
            'customer_email' => 'khang@example.com',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'payment_method' => 'cod',
            'note' => 'Giao giờ hành chính',
        ]);

        $order = Order::with('items')->firstOrFail();
        $response->assertRedirect(route('shop.checkout.success', $order));

        // Kiểm tra mã đơn, tiền, snapshot, trừ kho, tăng used_count & xóa session
        $this->assertMatchesRegularExpression('/^SNK-\d{8}-\d{4}$/', $order->order_code);
        $this->assertSame($this->customer->id, $order->user_id);
        $this->assertSame('VIP200K', $order->coupon_code_snapshot);
        $this->assertSame(3000000, (int) $order->subtotal);
        $this->assertSame(200000, (int) $order->discount_amount);
        $this->assertSame(0, (int) $order->shipping_fee);
        $this->assertSame(2800000, (int) $order->total_amount);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->order_status);

        $this->assertCount(1, $order->items);
        $item = $order->items->first();
        $this->assertSame('Nike Air Force 1 07', $item->sneaker_name_snapshot);
        $this->assertSame('NK-AF1-WHT-42', $item->sku_snapshot);
        $this->assertSame('Trắng', $item->color_snapshot);
        $this->assertSame('42', $item->size_snapshot);
        $this->assertSame(2, $item->quantity);
        $this->assertSame(3000000, (int) $item->line_total);

        $this->assertSame(3, $this->variant->fresh()->stock); // 5 - 2 = 3
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertEmpty(session('cart', []));
        $this->assertNull(session('coupon_code'));

        // Trang thành công hiển thị mã đơn và không hiển thị mã QR giả
        $this->actingAs($this->customer)
            ->get(route('shop.checkout.success', $order))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertDontSee('img.vietqr.io');
    }

    public function test_checkout_rolls_back_atomically_when_stock_is_insufficient(): void
    {
        $coupon = Coupon::create([
            'code' => 'SAFE100K',
            'discount_type' => 'fixed',
            'discount_value' => 100000,
            'min_order_amount' => 0,
            'usage_limit' => 10,
            'used_count' => 0,
            'is_active' => true,
        ]);

        // Thêm 2 đôi khi stock = 5
        $this->actingAs($this->customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $this->variant->id,
                'quantity' => 2,
            ])->assertOk();

        $this->actingAs($this->customer)
            ->postJson(route('shop.cart.coupon'), ['code' => 'SAFE100K'])
            ->assertOk();

        // Giả lập người khác mua trước làm kho chỉ còn 1 đôi
        $this->variant->update(['stock' => 1]);

        $this->actingAs($this->customer)
            ->post(route('shop.checkout.store'), [
                'customer_name' => 'Nguyễn Minh Khang',
                'customer_phone' => '0909123456',
                'province' => 'Thành phố Hồ Chí Minh',
                'ward' => 'Phường Tây Thạnh',
                'address_detail' => '140 Lê Trọng Tấn',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('shop.cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(1, $this->variant->fresh()->stock);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_customer_order_history_detail_and_order_policy_authorization(): void
    {
        $pendingOrder = $this->createOrderWithItem($this->customer, 'pending', 'cod', 'unpaid', 2);
        $shippingOrder = $this->createOrderWithItem($this->customer, 'shipping', 'cod', 'unpaid', 1);

        // Customer A xem danh sách & lọc theo trạng thái
        $this->actingAs($this->customer)
            ->get(route('shop.orders.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($pendingOrder->order_code)
            ->assertDontSee($shippingOrder->order_code);

        // Customer A xem chi tiết đơn của mình
        $this->actingAs($this->customer)
            ->get(route('shop.orders.show', $pendingOrder))
            ->assertOk()
            ->assertSee($pendingOrder->order_code);

        // Customer B bị chặn 403 bởi OrderPolicy khi truy cập đơn của Customer A
        $this->actingAs($this->otherCustomer)
            ->get(route('shop.orders.show', $pendingOrder))
            ->assertForbidden();

        $this->actingAs($this->otherCustomer)
            ->get(route('shop.checkout.success', $pendingOrder))
            ->assertForbidden();

        $this->actingAs($this->otherCustomer)
            ->post(route('shop.orders.cancel', $pendingOrder))
            ->assertForbidden();

        // Customer A không được hủy đơn đã chuyển sang shipping (OrderPolicy::cancel -> 403)
        $this->actingAs($this->customer)
            ->post(route('shop.orders.cancel', $shippingOrder))
            ->assertForbidden();

        // Đơn completed hiển thị nút điều hướng sang trang chi tiết để đánh giá sản phẩm
        $completedOrder = $this->createOrderWithItem($this->customer, 'completed', 'cod', 'paid', 1);
        $this->actingAs($this->customer)
            ->get(route('shop.orders.show', $completedOrder))
            ->assertOk()
            ->assertSee('Đánh giá sản phẩm')
            ->assertSee(route('shop.products.show', $this->variant->sneaker->slug) . '#reviews', false);

        // Customer A hủy đơn pending của chính mình -> hoàn tồn kho +2
        $stockBeforeCancel = $this->variant->fresh()->stock;
        $this->actingAs($this->customer)
            ->post(route('shop.orders.cancel', $pendingOrder), [
                'cancelled_reason' => 'Muốn đổi sang size 43',
            ])
            ->assertRedirect(route('shop.orders.show', $pendingOrder))
            ->assertSessionHas('ok');

        $pendingOrder->refresh();
        $this->assertSame('cancelled', $pendingOrder->order_status);
        $this->assertSame('Muốn đổi sang size 43', $pendingOrder->cancelled_reason);
        $this->assertSame($stockBeforeCancel + 2, $this->variant->fresh()->stock);
    }

    public function test_admin_orders_rbac_filter_state_machine_cod_auto_paid_and_single_restock_on_cancel(): void
    {
        // Guest -> login, Customer -> 403
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->actingAs($this->customer)->get(route('admin.orders.index'))->assertForbidden();

        $codOrder = $this->createOrderWithItem($this->customer, 'pending', 'cod', 'unpaid', 1);
        $paidConfirmedOrder = $this->createOrderWithItem($this->otherCustomer, 'confirmed', 'cod', 'paid', 2);

        // Admin lọc đa tiêu chí (kw + order_status + payment_status + from/to)
        $today = now()->toDateString();
        $this->actingAs($this->admin)
            ->get(route('admin.orders.index', [
                'kw' => $codOrder->order_code,
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'from' => $today,
                'to' => $today,
            ]))
            ->assertOk()
            ->assertSee($codOrder->order_code)
            ->assertDontSee($paidConfirmedOrder->order_code);

        // Admin xem chi tiết đơn COD
        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $codOrder))
            ->assertOk()
            ->assertSee($codOrder->order_code);

        // Chuyển tuần tự State Machine: pending -> confirmed -> shipping (chọn hãng tự sinh mã vận đơn) -> completed (đối soát COD)
        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $codOrder), [
                'order_status' => 'confirmed',
                'payment_status' => 'unpaid',
            ])
            ->assertRedirect(route('admin.orders.show', $codOrder))
            ->assertSessionHas('ok');

        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $codOrder), [
                'order_status' => 'shipping',
                'payment_status' => 'unpaid',
                'shipping_carrier' => 'ghn',
            ])
            ->assertRedirect(route('admin.orders.show', $codOrder));

        // Khi đơn COD chuyển completed (kèm đối soát COD) -> tự động payment_status = paid
        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $codOrder), [
                'order_status' => 'completed',
                'payment_status' => 'unpaid',
                'cod_reconciled' => '1',
            ])
            ->assertRedirect(route('admin.orders.show', $codOrder));

        $codOrder->refresh();
        $this->assertSame('completed', $codOrder->order_status);
        $this->assertSame('paid', $codOrder->payment_status);
        $this->assertSame('ghn', $codOrder->shipping_carrier);
        $this->assertMatchesRegularExpression('/^GHN-\d{8}-\d{4}$/', (string) $codOrder->tracking_code);
        $this->assertNotNull($codOrder->confirmed_at);
        $this->assertNotNull($codOrder->shipped_at);
        $this->assertNotNull($codOrder->completed_at);
        $this->assertSame('admin_reconciled', $codOrder->completion_source);

        // Chặn chuyển lùi trạng thái completed -> pending
        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $codOrder), [
                'order_status' => 'pending',
                'payment_status' => 'paid',
            ])
            ->assertSessionHasErrors('order_status');

        // Admin hủy đơn đã thanh toán -> hoàn kho ĐÚNG 1 LẦN + payment_status = refunded
        $stockBefore = $this->variant->fresh()->stock;
        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $paidConfirmedOrder), [
                'order_status' => 'cancelled',
                'payment_status' => 'paid',
                'cancelled_reason' => 'Khách yêu cầu hủy trước khi đóng gói',
            ])
            ->assertRedirect(route('admin.orders.show', $paidConfirmedOrder));

        $paidConfirmedOrder->refresh();
        $this->assertSame('cancelled', $paidConfirmedOrder->order_status);
        $this->assertSame('refunded', $paidConfirmedOrder->payment_status);
        $this->assertSame($stockBefore + 2, $this->variant->fresh()->stock);

        // Gửi lại PUT cancelled lần 2 -> KHÔNG cộng kho thêm lần nào nữa (anti double-restock)
        $this->actingAs($this->admin)
            ->put(route('admin.orders.update', $paidConfirmedOrder), [
                'order_status' => 'cancelled',
                'payment_status' => 'refunded',
                'cancelled_reason' => 'Gửi lặp',
            ])
            ->assertRedirect(route('admin.orders.show', $paidConfirmedOrder));

        $this->assertSame($stockBefore + 2, $this->variant->fresh()->stock);
    }

    private function createOrderWithItem(
        User $user,
        string $orderStatus,
        string $paymentMethod,
        string $paymentStatus,
        int $qty
    ): Order {
        $subtotal = 1500000 * $qty;
        $shippingFee = $subtotal >= 2000000 ? 0 : 35000;

        $order = Order::create([
            'order_code' => 'SNK-' . now()->format('Ymd') . '-' . fake()->unique()->numerify('####'),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_phone' => $user->phone ?? '0901234567',
            'customer_email' => $user->email,
            'province' => 'Thành phố Hồ Chí Minh',
            'district' => 'Quận Tân Phú',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'shipping_fee' => $shippingFee,
            'total_amount' => $subtotal + $shippingFee,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'order_status' => $orderStatus,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'sneaker_id' => $this->variant->sneaker_id,
            'variant_id' => $this->variant->id,
            'sneaker_name_snapshot' => $this->variant->sneaker->name,
            'sku_snapshot' => $this->variant->sku,
            'color_snapshot' => 'Trắng',
            'size_snapshot' => '42',
            'thumbnail_snapshot' => null,
            'unit_price' => 1500000,
            'quantity' => $qty,
            'line_total' => $subtotal,
        ]);

        return $order;
    }
}
