<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFulfillmentWebhookAndSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderFixture(string $status = 'confirmed', ?string $carrier = null, ?string $trackingCode = null): array
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'customer']);
        $brand = Brand::firstOrCreate(['slug' => 'nike'], ['name' => 'Nike']);
        $category = Category::firstOrCreate(['slug' => 'lifestyle'], ['name' => 'Lifestyle']);
        $color = Color::firstOrCreate(['slug' => 'trang'], ['name' => 'Trắng', 'hex_code' => '#FFFFFF']);
        $size = Size::firstOrCreate(['eu_size' => '42'], ['us_size' => '8.5', 'uk_size' => '7.5', 'foot_length_cm' => 26.5, 'sort_order' => 7]);

        $sneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'status' => 'active',
        ]);

        $variant = SneakerVariant::create([
            'sneaker_id' => $sneaker->id,
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'SKU-' . fake()->unique()->numerify('######'),
            'stock' => 5,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_code' => 'SNK-' . now()->format('Ymd') . '-' . fake()->unique()->numerify('####'),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '0909123456',
            'customer_email' => $customer->email,
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'subtotal' => 2500000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 2500000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => $status,
            'shipping_carrier' => $carrier,
            'tracking_code' => $trackingCode,
            'confirmed_at' => in_array($status, ['confirmed', 'shipping', 'completed'], true) ? now()->subHours(4) : null,
            'shipped_at' => in_array($status, ['shipping', 'completed'], true) ? now()->subHours(2) : null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'sneaker_id' => $sneaker->id,
            'variant_id' => $variant->id,
            'sneaker_name_snapshot' => $sneaker->name,
            'sku_snapshot' => $variant->sku,
            'color_snapshot' => 'Trắng',
            'size_snapshot' => '42',
            'unit_price' => 2500000,
            'quantity' => 1,
            'line_total' => 2500000,
        ]);

        return compact('admin', 'customer', 'sneaker', 'variant', 'order');
    }

    public function test_admin_must_select_carrier_to_ship_and_reconcile_cod_to_complete(): void
    {
        $f = $this->createOrderFixture('confirmed');

        // 1. Thiếu đơn vị vận chuyển -> chặn chuyển sang shipping
        $this->actingAs($f['admin'])
            ->put(route('admin.orders.update', $f['order']), [
                'order_status' => 'shipping',
                'payment_status' => 'unpaid',
            ])
            ->assertSessionHasErrors('shipping_carrier');

        $this->assertSame('confirmed', $f['order']->fresh()->order_status);

        // 2. Chọn Viettel Post -> tự sinh mã vận đơn VTP-YYYYMMDD-XXXX và ghi shipped_at
        $this->actingAs($f['admin'])
            ->put(route('admin.orders.update', $f['order']), [
                'order_status' => 'shipping',
                'payment_status' => 'unpaid',
                'shipping_carrier' => 'viettel_post',
            ])
            ->assertRedirect(route('admin.orders.show', $f['order']));

        $order = $f['order']->fresh();
        $this->assertSame('shipping', $order->order_status);
        $this->assertSame('viettel_post', $order->shipping_carrier);
        $this->assertMatchesRegularExpression('/^VTP-\d{8}-\d{4}$/', (string) $order->tracking_code);
        $this->assertNotNull($order->shipped_at);

        // Khách nhìn thấy Đơn vị vận chuyển & Mã vận đơn trên trang chi tiết đơn
        $this->actingAs($f['customer'])
            ->get(route('shop.orders.show', $order))
            ->assertOk()
            ->assertSee('Viettel Post')
            ->assertSee($order->tracking_code);

        // 3. Thử chuyển sang completed mà chưa tick xác nhận đối soát COD -> bị chặn
        $this->actingAs($f['admin'])
            ->put(route('admin.orders.update', $order), [
                'order_status' => 'completed',
                'payment_status' => 'unpaid',
            ])
            ->assertSessionHasErrors('cod_reconciled');

        $this->assertSame('shipping', $order->fresh()->order_status);

        // 4. Tick xác nhận đối soát COD -> hoàn thành + tự động paid + lưu nguồn admin_reconciled
        $this->actingAs($f['admin'])
            ->put(route('admin.orders.update', $order), [
                'order_status' => 'completed',
                'payment_status' => 'unpaid',
                'cod_reconciled' => '1',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('completed', $order->order_status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame('admin_reconciled', $order->completion_source);
    }

    public function test_shipping_webhook_validates_secret_completes_order_idempotently_and_unlocks_review(): void
    {
        config()->set('services.shipping.webhook_secret', 'test-carrier-secret');
        $f = $this->createOrderFixture('shipping', 'ghn', 'GHN-20261215-7777');

        // 1. Sai secret -> 401
        $this->postJson(route('api.webhooks.shipping'), [
            'tracking_code' => 'GHN-20261215-7777',
            'event' => 'delivered',
        ], ['X-Shipping-Webhook-Secret' => 'wrong-secret'])
            ->assertUnauthorized();

        // 2. Mã vận đơn không tồn tại -> 404
        $this->postJson(route('api.webhooks.shipping'), [
            'tracking_code' => 'GHN-NOT-EXIST',
            'event' => 'delivered',
        ], ['X-Shipping-Webhook-Secret' => 'test-carrier-secret'])
            ->assertNotFound();

        // 3. Sự kiện giao không thành công -> giữ nguyên trạng thái shipping
        $this->postJson(route('api.webhooks.shipping'), [
            'tracking_code' => 'GHN-20261215-7777',
            'event' => 'delivery_failed',
        ], ['X-Shipping-Webhook-Secret' => 'test-carrier-secret'])
            ->assertOk()
            ->assertJson(['ok' => true, 'order_status' => 'shipping']);

        // 4. Sự kiện delivered hợp lệ -> tự chốt completed + paid + carrier_webhook
        $this->postJson(route('api.webhooks.shipping'), [
            'tracking_code' => 'GHN-20261215-7777',
            'event' => 'delivered',
        ], ['X-Shipping-Webhook-Secret' => 'test-carrier-secret'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'already_completed' => false,
                'order_status' => 'completed',
                'payment_status' => 'paid',
                'completion_source' => 'carrier_webhook',
            ]);

        $completedOrder = $f['order']->fresh();
        $firstCompletedAt = $completedOrder->completed_at->toIso8601String();
        $this->assertSame('completed', $completedOrder->order_status);
        $this->assertSame('paid', $completedOrder->payment_status);

        // 5. Gọi trùng webhook lần 2 -> idempotent 200 OK, không đổi completed_at
        $this->postJson(route('api.webhooks.shipping'), [
            'tracking_code' => 'GHN-20261215-7777',
            'event' => 'delivered',
        ], ['X-Shipping-Webhook-Secret' => 'test-carrier-secret'])
            ->assertOk()
            ->assertJson(['ok' => true, 'already_completed' => true]);

        $this->assertSame($firstCompletedAt, $completedOrder->fresh()->completed_at->toIso8601String());

        // 6. Khách tự động được mở khóa đánh giá sản phẩm mà không cần bấm xác nhận nhận hàng
        $this->actingAs($f['customer'])
            ->post(route('shop.reviews.store', $f['sneaker']->id), [
                'rating' => 5,
                'fit_feedback' => 'true_to_size',
                'comment' => 'Giao hàng nhanh, giày chuẩn đẹp.',
            ])
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $f['customer']->id,
            'sneaker_id' => $f['sneaker']->id,
            'order_id' => $completedOrder->id,
        ]);
    }

    public function test_auto_complete_command_completes_overdue_shipped_orders_only(): void
    {
        $overdue = $this->createOrderFixture('shipping', 'ghtk', 'GHTK-20261201-0001');
        $overdue['order']->update(['shipped_at' => now()->subDays(8)]);

        $recent = $this->createOrderFixture('shipping', 'ghn', 'GHN-20261214-0002');
        $recent['order']->update(['shipped_at' => now()->subDays(2)]);

        $this->artisan('orders:auto-complete', ['--days' => 7])
            ->expectsOutputToContain('1 đơn hàng')
            ->assertExitCode(0);

        $overdueOrder = $overdue['order']->fresh();
        $this->assertSame('completed', $overdueOrder->order_status);
        $this->assertSame('paid', $overdueOrder->payment_status);
        $this->assertSame('auto_scheduler', $overdueOrder->completion_source);
        $this->assertNotNull($overdueOrder->completed_at);

        // Đơn mới gửi 2 ngày vẫn giữ ở trạng thái shipping
        $this->assertSame('shipping', $recent['order']->fresh()->order_status);
        $this->assertSame('unpaid', $recent['order']->fresh()->payment_status);
    }
}
