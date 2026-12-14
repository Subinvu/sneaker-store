<?php

namespace Tests\Feature\Admin;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_non_admin_cannot_access_or_toggle_banners(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $banner = Banner::create([
            'title' => 'Hero Test',
            'image_path' => 'banners/sample.jpg',
            'position' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->get(route('admin.banners.index'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('admin.banners.index'))->assertForbidden();
        $this->actingAs($customer)->patchJson(route('admin.banners.toggle', $banner))->assertForbidden();
    }

    public function test_admin_can_crud_banners_with_validation_and_image_cleanup(): void
    {
        Storage::fake('public');

        // Thiếu ảnh hoặc link nguy hiểm bị chặn
        $this->actingAs($this->admin)->post(route('admin.banners.store'), [
            'title' => 'Banner thiếu ảnh',
            'position' => 'hero',
            'sort_order' => 1,
            'link_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['image', 'link_url']);

        // Thêm banner hợp lệ
        $firstImage = UploadedFile::fake()->image('hero-1.jpg', 1200, 500);
        $this->actingAs($this->admin)->post(route('admin.banners.store'), [
            'title' => 'BST Mùa Đông 2026',
            'subtitle' => 'Giảm đến 25% toàn bộ dòng chạy bộ',
            'image' => $firstImage,
            'link_url' => '/sneakers?sale=1',
            'button_text' => 'Khám phá ngay',
            'position' => 'hero',
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('ok');

        $banner = Banner::where('title', 'BST Mùa Đông 2026')->firstOrFail();
        $oldPath = $banner->image_path;
        Storage::disk('public')->assertExists($oldPath);

        // Lọc theo vị trí & trạng thái
        $this->actingAs($this->admin)
            ->get(route('admin.banners.index', ['kw' => 'Mùa Đông', 'position' => 'hero', 'status' => 'active']))
            ->assertOk()
            ->assertSee('BST Mùa Đông 2026');

        // Cập nhật thay ảnh mới -> tự xóa ảnh cũ
        $newImage = UploadedFile::fake()->image('hero-2.webp', 1200, 500);
        $this->actingAs($this->admin)->put(route('admin.banners.update', $banner), [
            'title' => 'BST Mùa Đông 2026 (Đã cập nhật)',
            'subtitle' => 'Ưu đãi đặc biệt',
            'image' => $newImage,
            'link_url' => '/sneakers',
            'button_text' => 'Xem ngay',
            'position' => 'mid_section',
            'sort_order' => 2,
            'is_active' => 0,
        ])->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('ok');

        $banner->refresh();
        $this->assertSame('mid_section', $banner->position);
        $this->assertFalse($banner->is_active);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($banner->image_path);

        // Xóa banner -> xóa ảnh vật lý trên disk
        $currentPath = $banner->image_path;
        $this->actingAs($this->admin)
            ->delete(route('admin.banners.destroy', $banner))
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($currentPath);
    }

    public function test_ajax_toggle_banner_immediately_updates_storefront_homepage(): void
    {
        $banner = Banner::create([
            'title' => 'Banner Kiểm Thử AJAX Trang Chủ',
            'subtitle' => 'Hiển thị ở Hero Carousel',
            'image_path' => 'banners/hero-collection.jpg',
            'link_url' => '/sneakers',
            'button_text' => 'Mua ngay',
            'position' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Khi đang bật -> xuất hiện trên trang chủ
        $this->get(route('shop.home'))
            ->assertOk()
            ->assertSee('Banner Kiểm Thử AJAX Trang Chủ');

        // Tắt bằng AJAX PATCH
        $this->actingAs($this->admin)
            ->patchJson(route('admin.banners.toggle', $banner))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'id' => $banner->id,
                'is_active' => false,
            ]);

        // Trang chủ tự ẩn ngay lập tức
        $this->get(route('shop.home'))
            ->assertOk()
            ->assertDontSee('Banner Kiểm Thử AJAX Trang Chủ');

        // Bật lại bằng AJAX PATCH
        $this->actingAs($this->admin)
            ->patchJson(route('admin.banners.toggle', $banner))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'id' => $banner->id,
                'is_active' => true,
            ]);

        // Trang chủ hiện trở lại
        $this->get(route('shop.home'))
            ->assertOk()
            ->assertSee('Banner Kiểm Thử AJAX Trang Chủ');
    }
}
