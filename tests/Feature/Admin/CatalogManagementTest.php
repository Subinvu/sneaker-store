<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Sneaker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_non_admin_cannot_access_categories_or_brands(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->get(route('admin.brands.index'))->assertRedirect(route('login'));

        $this->actingAs($customer)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.brands.index'))->assertForbidden();
    }

    public function test_admin_can_crud_categories_with_search_and_null_on_delete(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Streetwear Retro',
            'slug' => '',
            'description' => 'Giày đường phố cổ điển.',
        ]);

        $response->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('ok');

        $category = Category::where('name', 'Streetwear Retro')->firstOrFail();
        $this->assertSame('streetwear-retro', $category->slug);

        // Chặn trùng tên khi thêm mới
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Streetwear Retro',
        ])->assertSessionHasErrors('name');

        // Cập nhật chính nó không bị lỗi unique
        $this->actingAs($this->admin)->put(route('admin.categories.update', $category), [
            'name' => 'Streetwear Retro',
            'slug' => 'streetwear-retro',
            'description' => 'Mô tả đã cập nhật.',
        ])->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('ok');

        // Tìm kiếm theo từ khóa
        $this->actingAs($this->admin)
            ->get(route('admin.categories.index', ['kw' => 'Streetwear']))
            ->assertOk()
            ->assertSee('Streetwear Retro');

        // Xóa danh mục không làm mất sản phẩm (category_id về null)
        $brand = Brand::factory()->create();
        $sneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('sneakers', [
            'id' => $sneaker->id,
            'category_id' => null,
        ]);
    }

    public function test_admin_can_crud_brands_with_logo_upload_replacement_and_cleanup(): void
    {
        Storage::fake('public');

        $logo = UploadedFile::fake()->image('asics.png', 200, 200);

        $this->actingAs($this->admin)->post(route('admin.brands.store'), [
            'name' => 'ASICS',
            'slug' => '',
            'logo' => $logo,
            'description' => 'Thương hiệu chạy bộ Nhật Bản.',
        ])->assertRedirect(route('admin.brands.index'))
            ->assertSessionHas('ok');

        $brand = Brand::where('name', 'ASICS')->firstOrFail();
        $this->assertSame('asics', $brand->slug);
        $this->assertNotNull($brand->logo_path);
        Storage::disk('public')->assertExists($brand->logo_path);

        // Chặn tệp không phải hình ảnh
        $invalidFile = UploadedFile::fake()->create('malware.pdf', 100, 'application/pdf');
        $this->actingAs($this->admin)->put(route('admin.brands.update', $brand), [
            'name' => 'ASICS',
            'slug' => 'asics',
            'logo' => $invalidFile,
        ])->assertSessionHasErrors('logo');

        // Thay logo mới -> tự xóa logo cũ
        $oldPath = $brand->logo_path;
        $newLogo = UploadedFile::fake()->image('asics-new.webp', 200, 200);

        $this->actingAs($this->admin)->put(route('admin.brands.update', $brand), [
            'name' => 'ASICS',
            'slug' => 'asics',
            'logo' => $newLogo,
        ])->assertRedirect(route('admin.brands.index'))
            ->assertSessionHas('ok');

        $brand->refresh();
        $this->assertNotSame($oldPath, $brand->logo_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($brand->logo_path);

        // Xóa thương hiệu -> dọn logo trên disk và không xóa sản phẩm
        $newPath = $brand->logo_path;
        $category = Category::factory()->create();
        $sneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.brands.destroy', $brand))
            ->assertRedirect(route('admin.brands.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
        Storage::disk('public')->assertMissing($newPath);
        $this->assertDatabaseHas('sneakers', [
            'id' => $sneaker->id,
            'brand_id' => null,
        ]);
    }

    public function test_invalid_special_char_slug_is_rejected_and_like_percent_is_escaped(): void
    {
        // Nhập slug toàn ký tự đặc biệt phải bị chặn thay vì tự biến đổi thành "at-at-at"
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Bad Slug Category',
            'slug' => '!!!@@@',
        ])->assertSessionHasErrors('slug');

        $this->actingAs($this->admin)->post(route('admin.brands.store'), [
            'name' => 'Bad Slug Brand',
            'slug' => '!!!@@@',
        ])->assertSessionHasErrors('slug');

        // Tìm kiếm '%' không khớp các bản ghi không chứa ký tự '%'
        Category::factory()->create(['name' => 'Running Shoes', 'slug' => 'running-shoes']);
        $this->actingAs($this->admin)
            ->get(route('admin.categories.index', ['kw' => '%']))
            ->assertOk()
            ->assertDontSee('Running Shoes');
    }

    public function test_admin_can_create_color_via_ajax_with_validation_and_rbac(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($customer)
            ->postJson(route('admin.colors.store'), [
                'name' => 'Tím Eva',
                'hex_code' => '#7c3aed',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson(route('admin.colors.store'), [
                'name' => '  Tím   Eva ',
                'hex_code' => '#7c3aed',
            ])
            ->assertCreated()
            ->assertJson([
                'ok' => true,
                'color' => [
                    'name' => 'Tím Eva',
                    'slug' => 'tim-eva',
                    'hex_code' => '#7C3AED',
                    'code' => 'TIM',
                ],
            ]);

        $this->assertDatabaseHas('colors', [
            'name' => 'Tím Eva',
            'slug' => 'tim-eva',
            'hex_code' => '#7C3AED',
        ]);

        // Trùng tên hoặc trùng slug không dấu đều bị chặn
        $this->actingAs($admin)
            ->postJson(route('admin.colors.store'), [
                'name' => 'Tim Eva',
                'hex_code' => '#7C3AED',
            ])
            ->assertUnprocessable();

        // Mã màu sai định dạng HEX bị chặn
        $this->actingAs($admin)
            ->postJson(route('admin.colors.store'), [
                'name' => 'Vàng Chanh',
                'hex_code' => 'not-a-hex',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hex_code');
    }
}
