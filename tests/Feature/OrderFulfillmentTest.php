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

class OrderFulfillmentTest extends TestCase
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

    public function test_admin_must_select_carrier_for_auto_tracking_and_reconcile_cod_to_complete(): void
    {
        $f = $this->createOrderFixture('confirmed');

        // 1. Chưa chọn đơn vị vận chuyển -> bị chặn chuyển sang shipping
        $this->actingAs($f['admin'])
            ->put(route('admin.orders.update', $f['order']), [
                'order_status' => 'shipping',
                'payment_status' => 'unpaid',
            ])
            ->assertSessionHasErrors('shipping_carrier');

        $this->assertSame('confirmed', $f['order']->fresh()->order_status);

        // 2. Chọn Viettel Post -> tự cấp mã vận đơn duy nhất VTP-YYYYMMDD-XXXX và ghi shipped_at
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

        // Khách thấy Đơn vị vận chuyển + Mã vận đơn trên trang chi tiết đơn hàng của mình
        $this->actingAs($f['customer'])
            ->get(route('shop.orders.show', $order))
            ->assertOk()
            ->assertSee('Viettel Post')
            ->assertSee($order->tracking_code);

        // 3. Thử chuyển sang completed mà chưa tick đối soát COD -> bị chặn
        $this->actingAs($f['admin'])
            ->put(route('admin.orders.update', $order), [
                'order_status' => 'completed',
                'payment_status' => 'unpaid',
            ])
            ->assertSessionHasErrors('cod_reconciled');

        $this->assertSame('shipping', $order->fresh()->order_status);

        // 4. Tick đối soát COD -> chốt completed + paid + unlock đánh giá xác thực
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

        $this->actingAs($f['customer'])
            ->post(route('shop.reviews.store', $f['sneaker']->id), [
                'rating' => 5,
                'fit_feedback' => 'true_to_size',
                'comment' => 'Đôi giày chuẩn đẹp, giao đúng hẹn.',
            ])
            ->assertSessionHas('ok');
    }

    public function test_overdue_shipping_order_shows_admin_warning_instead_of_false_completion(): void
    {
        $overdue = $this->createOrderFixture('shipping', 'ghn', 'GHN-20261201-0001');
        $overdue['order']->update(['shipped_at' => now()->subDays(7)]);

        $normal = $this->createOrderFixture('shipping', 'ghtk', 'GHTK-20261214-0002');
        $normal['order']->update(['shipped_at' => now()->subDays(2)]);

        $this->assertTrue($overdue['order']->fresh()->is_overdue_shipping);
        $this->assertFalse($normal['order']->fresh()->is_overdue_shipping);

        // Danh sách đơn hàng Admin hiện cảnh báo Quá hạn giao
        $this->actingAs($overdue['admin'])
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Quá hạn giao (7 ngày)');

        // Chi tiết đơn hàng quá hạn hiện banner nhắc kiểm tra mã vận đơn
        $this->actingAs($overdue['admin'])
            ->get(route('admin.orders.show', $overdue['order']))
            ->assertOk()
            ->assertSee('Đơn giao quá hạn — Cần kiểm tra với đơn vị vận chuyển')
            ->assertSee('GHN-20261201-0001');

        // Chi tiết đơn hàng giao bình thường (2 ngày) không hiện cảnh báo quá hạn
        $this->actingAs($overdue['admin'])
            ->get(route('admin.orders.show', $normal['order']))
            ->assertOk()
            ->assertDontSee('Đơn giao quá hạn — Cần kiểm tra với đơn vị vận chuyển');
    }
}
