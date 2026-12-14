<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\DashboardController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Sneaker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_computes_14_day_revenue_vip_customers_and_unsold_sneakers(): void
    {
        $admin = User::factory()->admin()->create();
        $vipCustomer = User::factory()->create(['name' => 'Khách VIP Tiêu Cao', 'role' => 'customer']);
        $regularCustomer = User::factory()->create(['name' => 'Khách Thường', 'role' => 'customer']);

        $brand = Brand::factory()->create(['name' => 'Nike']);
        $category = Category::factory()->create(['name' => 'Lifestyle']);

        $soldSneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Giày Đã Bán Chạy',
            'price' => 4000000,
            'sale_price' => null,
        ]);

        $unsoldSneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Giày Chưa Ai Mua',
            'price' => 2500000,
            'sale_price' => null,
        ]);

        $onlyCancelledSneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Giày Chỉ Có Đơn Hủy',
            'price' => 2200000,
            'sale_price' => null,
        ]);

        $trashedSneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Giày Trong Thùng Rác',
            'price' => 1900000,
            'sale_price' => null,
        ]);
        $trashedSneaker->delete();

        // Đơn hợp lệ trong 14 ngày của Khách VIP (4.000.000đ >= VIP_MIN_SPENT)
        $vipOrder = $this->createOrderWithItem($vipCustomer, $soldSneaker, 4000000, 'completed', now()->subDays(2));

        // Đơn hợp lệ của Khách Thường (1.500.000đ < VIP_MIN_SPENT) nhưng ngoài 14 ngày (20 ngày trước)
        $this->createOrderWithItem($regularCustomer, $soldSneaker, 1500000, 'completed', now()->subDays(20));

        // Đơn bị hủy trong 14 ngày cho onlyCancelledSneaker -> không tính doanh thu & vẫn tính là chưa bán
        $this->createOrderWithItem($regularCustomer, $onlyCancelledSneaker, 5000000, 'cancelled', now()->subDay());

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('revenueChartLabels', fn (array $labels) => count($labels) === 14)
            ->assertViewHas('revenue14DaysTotal', 4000000)
            ->assertViewHas('vipMinSpent', DashboardController::VIP_MIN_SPENT)
            ->assertViewHas('vipCustomers', function ($vips) use ($vipCustomer, $regularCustomer) {
                $ids = $vips->pluck('id')->all();

                return in_array($vipCustomer->id, $ids, true)
                    && ! in_array($regularCustomer->id, $ids, true);
            })
            ->assertViewHas('unsoldSneakersCount', 2)
            ->assertViewHas('unsoldSneakers', function ($unsold) use ($unsoldSneaker, $onlyCancelledSneaker, $soldSneaker, $trashedSneaker) {
                $ids = $unsold->pluck('id')->all();

                return in_array($unsoldSneaker->id, $ids, true)
                    && in_array($onlyCancelledSneaker->id, $ids, true)
                    && ! in_array($soldSneaker->id, $ids, true)
                    && ! in_array($trashedSneaker->id, $ids, true);
            });

        $response->assertSee('Doanh thu bán hàng 14 ngày gần nhất')
            ->assertSee('Khách VIP Tiêu Cao')
            ->assertSee('Giày Chưa Ai Mua')
            ->assertSee('Giày Chỉ Có Đơn Hủy')
            ->assertDontSee('Giày Trong Thùng Rác');

        $this->assertNotNull($vipOrder->id);
    }

    private function createOrderWithItem(
        User $user,
        Sneaker $sneaker,
        int $amount,
        string $status,
        Carbon $createdAt
    ): Order {
        $order = Order::create([
            'order_code' => 'SNK-'.$createdAt->format('Ymd').'-'.random_int(1000, 9999),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_phone' => '0901234567',
            'customer_email' => $user->email,
            'province' => 'TP. Hồ Chí Minh',
            'district' => 'Quận Tân Phú',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => $amount,
            'payment_method' => 'cod',
            'payment_status' => $status === 'completed' ? 'paid' : 'unpaid',
            'order_status' => $status,
        ]);

        $order->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->saveQuietly();

        OrderItem::create([
            'order_id' => $order->id,
            'sneaker_id' => $sneaker->id,
            'variant_id' => null,
            'sneaker_name_snapshot' => $sneaker->name,
            'sku_snapshot' => $sneaker->style_code.'-TEST',
            'color_snapshot' => 'Trắng',
            'size_snapshot' => '42',
            'unit_price' => $amount,
            'quantity' => 1,
            'line_total' => $amount,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $order;
    }
}
