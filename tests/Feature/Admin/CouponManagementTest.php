<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_non_admin_cannot_access_coupons(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->get(route('admin.coupons.index'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('admin.coupons.index'))->assertForbidden();
    }

    public function test_admin_can_crud_coupons_with_business_validation_and_discount_compatibility(): void
    {
        // Tạo mã giảm theo % (nhập chữ thường -> tự chuyển in hoa)
        $this->actingAs($this->admin)->post(route('admin.coupons.store'), [
            'code' => '  winter15 ',
            'discount_type' => 'percent',
            'discount_value' => 15,
            'min_order_amount' => 1500000,
            'max_discount_amount' => 300000,
            'usage_limit' => 50,
            'starts_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'expires_at' => now()->addDays(14)->format('Y-m-d\TH:i'),
            'is_active' => 1,
        ])->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHas('ok');

        $coupon = Coupon::where('code', 'WINTER15')->firstOrFail();
        $this->assertTrue($coupon->isValidForAmount(2500000));
        $this->assertSame(300000, $coupon->calculateDiscount(2500000)); // Áp trần 300k thay vì 375k
        $this->assertFalse($coupon->isValidForAmount(1000000)); // Dưới mức tối thiểu 1.5tr

        // Chặn trùng mã (không phân biệt hoa thường), phần trăm > 100%, ngày hết hạn trước ngày bắt đầu
        $this->actingAs($this->admin)->post(route('admin.coupons.store'), [
            'code' => 'winter15',
            'discount_type' => 'percent',
            'discount_value' => 120,
            'min_order_amount' => 0,
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'expires_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['code', 'discount_value', 'expires_at']);

        // Giả lập mã đã dùng 5 lượt -> chặn đặt usage_limit < 5
        $coupon->update(['used_count' => 5]);
        $this->actingAs($this->admin)->put(route('admin.coupons.update', $coupon), [
            'code' => 'WINTER15',
            'discount_type' => 'percent',
            'discount_value' => 15,
            'min_order_amount' => 1500000,
            'usage_limit' => 3,
            'is_active' => 1,
        ])->assertSessionHasErrors('usage_limit');

        // Cập nhật chính nó sang giảm tiền mặt cố định -> tự xóa max_discount_amount
        $this->actingAs($this->admin)->put(route('admin.coupons.update', $coupon), [
            'code' => 'WINTER15',
            'discount_type' => 'fixed',
            'discount_value' => 250000,
            'min_order_amount' => 2000000,
            'max_discount_amount' => 500000,
            'usage_limit' => 20,
            'is_active' => 1,
        ])->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHas('ok');

        $coupon->refresh();
        $this->assertSame('fixed', $coupon->discount_type);
        $this->assertNull($coupon->max_discount_amount);
        $this->assertSame(250000, $coupon->calculateDiscount(2500000));

        // Tìm kiếm & lọc theo loại giảm + trạng thái
        $this->actingAs($this->admin)
            ->get(route('admin.coupons.index', ['kw' => 'winter', 'discount_type' => 'fixed', 'status' => 'active']))
            ->assertOk()
            ->assertSee('WINTER15');

        // Xóa mã đã gắn đơn hàng -> giữ nguyên đơn hàng & snapshot mã
        $order = Order::create([
            'order_code' => 'SNK-20261211-9001',
            'user_id' => $this->admin->id,
            'coupon_id' => $coupon->id,
            'coupon_code_snapshot' => $coupon->code,
            'customer_name' => 'Nguyễn Văn Test',
            'customer_phone' => '0901234567',
            'province' => 'TP. Hồ Chí Minh',
            'district' => 'Quận Tân Phú',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'subtotal' => 2500000,
            'discount_amount' => 250000,
            'shipping_fee' => 0,
            'total_amount' => 2250000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'coupon_id' => null,
            'coupon_code_snapshot' => 'WINTER15',
        ]);
    }
}
