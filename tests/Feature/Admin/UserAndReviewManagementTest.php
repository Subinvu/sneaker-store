<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Review;
use App\Models\Sneaker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAndReviewManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_non_admin_cannot_manage_users_or_reviews(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();
        $sneaker = Sneaker::factory()->create(['brand_id' => $brand->id, 'category_id' => $category->id]);
        $review = Review::create([
            'sneaker_id' => $sneaker->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Rất đẹp!',
            'is_approved' => true,
        ]);

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.reviews.index'))->assertRedirect(route('login'));

        $this->actingAs($customer)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($customer)->patchJson(route('admin.users.toggle', $this->admin))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($customer)->patchJson(route('admin.reviews.toggle', $review))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.reviews.destroy', $review))->assertForbidden();
    }

    public function test_admin_can_list_filter_and_lock_other_users_but_cannot_self_lock(): void
    {
        $customer = User::factory()->create([
            'name' => 'Khách Kiểm Thử',
            'email' => 'khach.test@example.com',
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Tìm kiếm & lọc vai trò
        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['kw' => 'khach.test', 'role' => 'customer', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Khách Kiểm Thử');

        // Cấm Admin tự khóa chính mình (cả AJAX lẫn thường)
        $this->actingAs($this->admin)
            ->patchJson(route('admin.users.toggle', $this->admin))
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle', $this->admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);

        // Khóa tài khoản khác thành công qua AJAX
        $this->actingAs($this->admin)
            ->patchJson(route('admin.users.toggle', $customer))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'id' => $customer->id,
                'is_active' => false,
            ]);

        $this->assertFalse($customer->fresh()->is_active);

        // Mở khóa trở lại
        $this->actingAs($this->admin)
            ->patchJson(route('admin.users.toggle', $customer))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'id' => $customer->id,
                'is_active' => true,
            ]);

        $this->assertTrue($customer->fresh()->is_active);
    }

    public function test_admin_can_filter_toggle_and_delete_reviews_including_trashed_sneaker(): void
    {
        $customer = User::factory()->create(['name' => 'Người Đánh Giá', 'role' => 'customer']);
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();
        $sneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Nike Dunk Low Test',
        ]);

        $review = Review::create([
            'sneaker_id' => $sneaker->id,
            'user_id' => $customer->id,
            'rating' => 4,
            'fit_feedback' => 'true_to_size',
            'comment' => 'Giày đi rất êm chân.',
            'is_approved' => true,
        ]);

        // Kể cả khi sản phẩm bị xóa mềm vào thùng rác, trang quản lý đánh giá vẫn hiển thị bình thường
        $sneaker->delete();

        $this->actingAs($this->admin)
            ->get(route('admin.reviews.index', ['kw' => 'Dunk Low', 'rating' => '4', 'status' => 'approved']))
            ->assertOk()
            ->assertSee('Nike Dunk Low Test')
            ->assertSee('Giày đi rất êm chân.');

        // Ẩn đánh giá bằng AJAX
        $this->actingAs($this->admin)
            ->patchJson(route('admin.reviews.toggle', $review))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'id' => $review->id,
                'is_approved' => false,
            ]);

        $this->assertSame(0, Review::approved()->whereKey($review->id)->count());

        // Xóa đánh giá vi phạm
        $this->actingAs($this->admin)
            ->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect(route('admin.reviews.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_locked_user_is_blocked_from_logging_in_and_like_percent_is_escaped(): void
    {
        $customer = User::factory()->create([
            'email' => 'locked.user@example.com',
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Admin khóa tài khoản khách
        $this->actingAs($this->admin)
            ->patchJson(route('admin.users.toggle', $customer))
            ->assertOk()
            ->assertJson(['ok' => true, 'is_active' => false]);

        // Đăng xuất Admin và thử đăng nhập bằng tài khoản bị khóa -> phải bị chặn
        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => 'locked.user@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Tìm kiếm '%' trên trang đánh giá không trả về đánh giá không chứa ký tự '%'
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();
        $sneaker = Sneaker::factory()->create(['brand_id' => $brand->id, 'category_id' => $category->id]);
        Review::create([
            'sneaker_id' => $sneaker->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Đánh giá bình thường không có dấu phần trăm',
            'is_approved' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.reviews.index', ['kw' => '%']))
            ->assertOk()
            ->assertDontSee('Đánh giá bình thường không có dấu phần trăm');
    }
}
