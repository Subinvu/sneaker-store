<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_homepage_renders_successfully(): void
    {
        $response = $this->get(route('shop.home'));

        $response->assertOk();
        $response->assertSee('SneakerHub');
    }

    public function test_guest_is_redirected_to_login_when_accessing_admin(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_receives_403_when_accessing_admin(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_inactive_admin_receives_403_when_accessing_admin(): void
    {
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($inactiveAdmin)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_active_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Bảng điều khiển');
    }

    public function test_dashboard_route_redirects_by_user_role(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertRedirect(route('shop.home'));
    }

    public function test_locked_user_cannot_login_and_receives_vietnamese_error(): void
    {
        $lockedUser = User::factory()->create(['is_active' => false]);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $lockedUser->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_profile_can_update_phone_and_address_and_rejects_invalid_phone(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->patch(route('profile.update'), [
                'name' => 'Nguyễn Minh Quân',
                'email' => $customer->email,
                'phone' => '0909888777',
                'address' => '140 Lê Trọng Tấn, Tân Phú, TP.HCM',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $customer->refresh();
        $this->assertSame('0909888777', $customer->phone);
        $this->assertSame('140 Lê Trọng Tấn, Tân Phú, TP.HCM', $customer->address);

        $this->actingAs($customer)
            ->patch(route('profile.update'), [
                'name' => 'Nguyễn Minh Quân',
                'email' => $customer->email,
                'phone' => 'abc-invalid',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_custom_monochrome_403_and_404_pages_render_correctly(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Không có quyền truy cập')
            ->assertDontSee($customer->email);

        $this->get('/duong-dan-khong-ton-tai-sneakerhub')
            ->assertNotFound()
            ->assertSee('Không tìm thấy trang yêu cầu');
    }
}
