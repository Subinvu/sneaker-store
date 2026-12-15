<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerImage;
use App\Models\SneakerVariant;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SneakerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSneakerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function seedCatalogAndSneakers(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(SneakerSeeder::class);
    }

    // TC01: Sidebar active state & breadcrumb on sneaker pages
    public function test_tc01_sidebar_and_breadcrumb_render_correctly_for_admin_sneakers(): void
    {
        $this->seedCatalogAndSneakers();
        $sneaker = Sneaker::firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.index'))
            ->assertOk()
            ->assertSee('Danh sách sản phẩm')
            ->assertSee('Sản phẩm Sneaker');

        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.create'))
            ->assertOk()
            ->assertSee('Thêm sản phẩm mới')
            ->assertDontSee('name="slug"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.show', $sneaker))
            ->assertOk()
            ->assertSee($sneaker->style_code);

        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.edit', $sneaker))
            ->assertOk()
            ->assertSee($sneaker->name)
            ->assertDontSee('name="slug"', false);
    }

    // TC02: Access control for guest, customer, and inactive admin
    public function test_tc02_unauthorized_users_cannot_access_admin_sneaker_routes(): void
    {
        $this->seedCatalogAndSneakers();
        $sneaker = Sneaker::firstOrFail();
        $image = $sneaker->images()->firstOrFail();

        // Guest -> redirect login
        $this->get(route('admin.sneakers.index'))->assertRedirect(route('login'));
        $this->post(route('admin.sneakers.store'), [])->assertRedirect(route('login'));
        $this->delete(route('admin.sneakers.destroy', $sneaker))->assertRedirect(route('login'));

        // Customer -> 403 Forbidden
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get(route('admin.sneakers.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.sneakers.create'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.sneakers.show', $sneaker))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.sneakers.edit', $sneaker))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.sneakers.images.destroy', [$sneaker, $image]))->assertForbidden();

        // Inactive admin -> 403 Forbidden
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);
        $this->actingAs($inactiveAdmin)->get(route('admin.sneakers.index'))->assertForbidden();
    }

    // TC03: Index pagination (10 per page) & continuous STT across pages (24 seeded sneakers)
    public function test_tc03_index_displays_paginated_sneakers_with_continuous_stt_and_stock(): void
    {
        $this->seedCatalogAndSneakers(); // 24 sneakers

        $page1 = $this->actingAs($this->admin)->get(route('admin.sneakers.index'));
        $page1->assertOk()
            ->assertSee('Trang 1 / 3')
            ->assertSee('Hiển thị')
            ->assertViewHas('sneakers', fn ($paginator) => $paginator->count() === 10 && $paginator->total() === 24);

        $page2 = $this->actingAs($this->admin)->get(route('admin.sneakers.index', ['page' => 2]));
        $page2->assertOk()
            ->assertSee('Trang 2 / 3')
            ->assertSee('<td class="ps-3 text-muted small">11</td>', false)
            ->assertSee('<td class="ps-3 text-muted small">20</td>', false)
            ->assertViewHas('sneakers', fn ($paginator) => $paginator->count() === 10);

        $page3 = $this->actingAs($this->admin)->get(route('admin.sneakers.index', ['page' => 3]));
        $page3->assertOk()
            ->assertSee('Trang 3 / 3')
            ->assertSee('<td class="ps-3 text-muted small">21</td>', false)
            ->assertSee('<td class="ps-3 text-muted small">24</td>', false)
            ->assertViewHas('sneakers', fn ($paginator) => $paginator->count() === 4);
    }

    // TC04: Multi-criteria filter (brand + keyword matching name/style_code/silhouette)
    public function test_tc04_multi_criteria_filter_by_brand_and_keyword(): void
    {
        $this->seedCatalogAndSneakers();
        $nike = Brand::where('slug', 'nike')->firstOrFail();

        $response = $this->actingAs($this->admin)->get(route('admin.sneakers.index', [
            'brand_id' => $nike->id,
            'kw' => 'Air',
        ]));

        $response->assertOk()
            ->assertSee("Nike Air Force 1 '07 Triple White")
            ->assertSee('Nike Air Zoom Pegasus 41')
            ->assertDontSee('Nike Dunk Low Retro Panda')
            ->assertDontSee('Adidas Samba OG Cloud White');
    }

    // TC05: Pagination preserves filter query string
    public function test_tc05_pagination_preserves_filter_query_string(): void
    {
        $this->seed(CatalogSeeder::class);
        $brand = Brand::firstOrFail();
        $category = Category::firstOrFail();

        Sneaker::factory()->count(13)->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'gender' => 'unisex',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.sneakers.index', [
            'gender' => 'unisex',
            'status' => 'active',
        ]));

        $response->assertOk()
            ->assertSee('gender=unisex', false)
            ->assertSee('status=active', false)
            ->assertSee('page=2', false);

        $page2 = $this->actingAs($this->admin)->get(route('admin.sneakers.index', [
            'gender' => 'unisex',
            'status' => 'active',
            'page' => 2,
        ]));

        $page2->assertOk()
            ->assertViewHas('sneakers', fn ($p) => $p->count() === 3 && $p->total() === 13);
    }

    // TC06: Empty required fields show Vietnamese validation errors (codes are auto-generated)
    public function test_tc06_empty_required_fields_fail_with_vietnamese_messages(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.sneakers.create'))
            ->post(route('admin.sneakers.store'), [
                'name' => '',
                'price' => '',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'status' => 'active',
                'variants' => [
                    [
                        'color_id' => '',
                        'size_id' => '',
                        'stock' => '',
                    ],
                ],
            ]);

        $response->assertRedirect(route('admin.sneakers.create'))
            ->assertSessionHasErrors([
                'name' => 'Tên sản phẩm không được để trống.',
                'price' => 'Giá gốc không được để trống.',
                'variants.0.color_id' => 'Chọn màu sắc cho dòng biến thể.',
                'variants.0.size_id' => 'Chọn kích cỡ cho dòng biến thể.',
                'variants.0.stock' => 'Nhập tồn kho cho dòng biến thể.',
            ]);
    }

    // TC07: Custom Rule NoForbiddenWords blocks forbidden terms
    public function test_tc07_no_forbidden_words_rule_blocks_counterfeit_names(): void
    {
        foreach (['Nike Dunk Low Fake', 'Adidas Samba Rep 1:1', 'Giày Hàng Nhái Cao Cấp'] as $badName) {
            $response = $this->actingAs($this->admin)
                ->post(route('admin.sneakers.store'), [
                    'name' => $badName,
                    'style_code' => 'TEST-'.rand(1000, 9999),
                    'gender' => 'unisex',
                    'fit_note' => 'true_to_size',
                    'price' => 2500000,
                    'status' => 'active',
                ]);

            $response->assertSessionHasErrors('name');
            $errorMsg = session('errors')->first('name');
            $this->assertStringContainsString('không được chứa từ khóa cấm', $errorMsg);
        }
    }

    // TC08: sale_price >= price is rejected
    public function test_tc08_sale_price_must_be_strictly_less_than_price(): void
    {
        foreach ([2000000, 2500000] as $invalidSale) {
            $response = $this->actingAs($this->admin)
                ->post(route('admin.sneakers.store'), [
                    'name' => 'Nike Test Price Check',
                    'style_code' => 'PRICE-'.$invalidSale,
                    'gender' => 'unisex',
                    'fit_note' => 'true_to_size',
                    'price' => 2000000,
                    'sale_price' => $invalidSale,
                    'status' => 'active',
                ]);

            $response->assertSessionHasErrors([
                'sale_price' => 'Giá khuyến mãi phải nhỏ hơn giá gốc.',
            ]);
        }
    }

    // TC09: Non-image file or file > 2MB rejected for thumbnail & gallery
    public function test_tc09_invalid_file_type_and_oversized_upload_are_rejected(): void
    {
        Storage::fake('public');

        // Non-image file
        $txtFile = UploadedFile::fake()->create('document.txt', 50, 'text/plain');
        $pdfFile = UploadedFile::fake()->create('brochure.pdf', 100, 'application/pdf');

        $this->actingAs($this->admin)
            ->post(route('admin.sneakers.store'), [
                'name' => 'Nike File Type Test',
                'style_code' => 'FILE-001',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'price' => 2500000,
                'status' => 'active',
                'thumbnail' => $txtFile,
                'gallery' => [$pdfFile],
            ])
            ->assertSessionHasErrors(['thumbnail', 'gallery.0']);

        // Oversized image (> 2048 KB)
        $bigThumb = UploadedFile::fake()->image('huge.jpg')->size(2500);
        $bigGallery = UploadedFile::fake()->image('huge-gallery.png')->size(3000);

        $this->actingAs($this->admin)
            ->post(route('admin.sneakers.store'), [
                'name' => 'Nike File Size Test',
                'style_code' => 'FILE-002',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'price' => 2500000,
                'status' => 'active',
                'thumbnail' => $bigThumb,
                'gallery' => [$bigGallery],
            ])
            ->assertSessionHasErrors(['thumbnail', 'gallery.0']);

        $this->assertStringContainsString('2MB', session('errors')->first('thumbnail'));
        $this->assertStringContainsString('2MB', session('errors')->first('gallery.0'));
    }

    // TC10: Variant cross-row duplicate (color+size) is blocked and old input preserved
    public function test_tc10_variant_duplicate_combo_and_sku_are_blocked_and_old_input_preserved(): void
    {
        $this->seedCatalogAndSneakers();
        $color = Color::firstOrFail();
        $size1 = Size::orderBy('sort_order')->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.sneakers.store'), [
                'name' => 'Nike Variant Validation Test',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'price' => 2900000,
                'status' => 'active',
                'variants' => [
                    [
                        'color_id' => $color->id,
                        'size_id' => $size1->id,
                        'stock' => 5,
                        'is_active' => '1',
                    ],
                    [
                        'color_id' => $color->id,
                        'size_id' => $size1->id,
                        'stock' => 7,
                        'is_active' => '1',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors(['variants.1.size_id']);
        $this->assertNotEmpty(session('_old_input.variants'));
    }

    // TC11 & TC12: Store sneaker with auto-generated codes, gallery-to-thumbnail fallback, variants, and auto unique slug (-2)
    public function test_tc11_and_tc12_create_sneaker_with_uploads_variants_and_unique_slug(): void
    {
        Storage::fake('public');
        $this->seed(CatalogSeeder::class);

        $brand = Brand::where('slug', 'nike')->firstOrFail();
        $category = Category::where('slug', 'running')->firstOrFail();
        $color1 = Color::firstOrFail();
        $size1 = Size::orderBy('sort_order')->firstOrFail();
        $size2 = Size::orderBy('sort_order')->skip(1)->firstOrFail();

        $thumb = UploadedFile::fake()->image('airmax97.jpg', 800, 600);
        $gallery1 = UploadedFile::fake()->image('g1.png', 800, 600);
        $gallery2 = UploadedFile::fake()->image('g2.webp', 800, 600);

        // TC11: First sneaker -> style_code, slug, and variant SKUs are all auto-generated
        $res1 = $this->actingAs($this->admin)->post(route('admin.sneakers.store'), [
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Nike Air Max 97 Silver Bullet',
            'silhouette' => 'Air Max 97',
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'upper_material' => 'Da tổng hợp & Lưới',
            'price' => 4200000,
            'sale_price' => 3790000,
            'status' => 'active',
            'is_featured' => '1',
            'thumbnail' => $thumb,
            'gallery' => [$gallery1, $gallery2],
            'gallery_color_id' => $color1->id,
            'gallery_caption' => 'Ảnh chi tiết',
            'variants' => [
                [
                    'color_id' => $color1->id,
                    'size_id' => $size1->id,
                    'price_override' => '',
                    'stock' => 5,
                    'is_active' => '1',
                ],
                [
                    'color_id' => $color1->id,
                    'size_id' => $size2->id,
                    'price_override' => 3900000,
                    'stock' => 8,
                    'is_active' => '1',
                ],
            ],
        ]);

        $res1->assertRedirect(route('admin.sneakers.index'))
            ->assertSessionHas('ok');

        $sneaker1 = Sneaker::where('slug', 'nike-air-max-97-silver-bullet')->with(['variants', 'images'])->firstOrFail();
        $this->assertMatchesRegularExpression('/^NK-\d{4}-\d{4}$/', $sneaker1->style_code);
        $this->assertNotNull($sneaker1->thumbnail_path);
        Storage::disk('public')->assertExists($sneaker1->thumbnail_path);
        $this->assertCount(2, $sneaker1->images);
        foreach ($sneaker1->images as $img) {
            Storage::disk('public')->assertExists($img->image_path);
            $this->assertSame($color1->id, $img->color_id);
        }
        $this->assertCount(2, $sneaker1->variants);
        $this->assertSame(13, (int) $sneaker1->variants->sum('stock'));
        foreach ($sneaker1->variants as $v) {
            $this->assertStringStartsWith($sneaker1->style_code . '-', $v->sku);
        }

        // Check index shows auto-generated style_code, 13 đôi & 2 biến thể
        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.index'))
            ->assertOk()
            ->assertSee($sneaker1->style_code)
            ->assertSee('13 đôi')
            ->assertSee('2 biến thể');

        // TC12: Second sneaker with same name & ONLY gallery image (no thumbnail) -> -2 slug + first gallery becomes thumbnail!
        $galleryOnly = UploadedFile::fake()->image('gallery-fallback.jpg', 800, 600);
        $res2 = $this->actingAs($this->admin)->post(route('admin.sneakers.store'), [
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Nike Air Max 97 Silver Bullet',
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'price' => 4200000,
            'status' => 'draft',
            'gallery' => [$galleryOnly],
            'variants' => [],
        ]);

        $res2->assertRedirect(route('admin.sneakers.index'))->assertSessionHas('ok');
        $sneaker2 = Sneaker::where('slug', 'nike-air-max-97-silver-bullet-2')->with('images')->firstOrFail();
        $this->assertNotSame($sneaker1->style_code, $sneaker2->style_code);
        $this->assertNotNull($sneaker2->thumbnail_path);
        $this->assertSame($sneaker2->images->first()->image_path, $sneaker2->thumbnail_path);
    }

    // TC13: Show page renders full metadata, gallery, and variant table
    public function test_tc13_show_page_displays_full_details_gallery_and_variants(): void
    {
        $this->seedCatalogAndSneakers();
        $sneaker = Sneaker::with(['variants', 'images'])->firstOrFail();
        $firstVariant = $sneaker->variants->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.show', $sneaker))
            ->assertOk()
            ->assertSee($sneaker->name)
            ->assertSee($sneaker->style_code)
            ->assertSee($firstVariant->sku)
            ->assertSee('Danh sách biến thể')
            ->assertSee('Mã kho biến thể');
    }

    // TC14: Update keeping own style_code/slug/sku + edit/add/delete/swap variants
    public function test_tc14_update_keeps_own_unique_fields_and_syncs_variants_including_swaps(): void
    {
        $this->seed(CatalogSeeder::class);
        $color1 = Color::firstOrFail();
        $color2 = Color::skip(1)->firstOrFail();
        $size1 = Size::orderBy('sort_order')->firstOrFail();
        $size2 = Size::orderBy('sort_order')->skip(1)->firstOrFail();
        $size3 = Size::orderBy('sort_order')->skip(2)->firstOrFail();

        $sneaker = Sneaker::factory()->create([
            'name' => 'Nike Air Max 97 Silver Bullet',
            'slug' => 'nike-air-max-97-silver-bullet',
            'style_code' => 'DM0028-002',
            'price' => 4200000,
            'sale_price' => 3790000,
        ]);

        $v1 = SneakerVariant::create([
            'sneaker_id' => $sneaker->id,
            'color_id' => $color1->id,
            'size_id' => $size1->id,
            'sku' => 'DM0028-002-V1',
            'stock' => 5,
            'is_active' => true,
        ]);
        $v2 = SneakerVariant::create([
            'sneaker_id' => $sneaker->id,
            'color_id' => $color1->id,
            'size_id' => $size2->id,
            'sku' => 'DM0028-002-V2',
            'stock' => 8,
            'is_active' => true,
        ]);

        // Keep immutable style_code; update v1, remove v2, add v3 with auto-generated SKUs
        $res = $this->actingAs($this->admin)->put(route('admin.sneakers.update', $sneaker), [
            'brand_id' => $sneaker->brand_id,
            'category_id' => $sneaker->category_id,
            'name' => 'Nike Air Max 97 Silver Bullet',
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'price' => 4200000,
            'sale_price' => 3690000,
            'status' => 'active',
            'variants' => [
                [
                    'id' => $v1->id,
                    'color_id' => $color1->id,
                    'size_id' => $size1->id,
                    'stock' => 12,
                    'is_active' => '1',
                ],
                [
                    'id' => '',
                    'color_id' => $color2->id,
                    'size_id' => $size3->id,
                    'price_override' => 3800000,
                    'stock' => 4,
                    'is_active' => '1',
                ],
            ],
        ]);

        $res->assertRedirect(route('admin.sneakers.index'))->assertSessionHas('ok');

        $sneaker->refresh();
        $this->assertSame('DM0028-002', $sneaker->style_code);
        $this->assertSame('3690000', (string) $sneaker->sale_price);
        $this->assertDatabaseHas('sneaker_variants', ['id' => $v1->id, 'stock' => 12]);
        $this->assertDatabaseMissing('sneaker_variants', ['id' => $v2->id]);
        $this->assertCount(2, $sneaker->variants);

        // Also verify swapping combos between two kept rows works without SQL unique crash
        $v3 = $sneaker->variants()->where('color_id', $color2->id)->where('size_id', $size3->id)->firstOrFail();
        $swapRes = $this->actingAs($this->admin)->put(route('admin.sneakers.update', $sneaker), [
            'brand_id' => $sneaker->brand_id,
            'category_id' => $sneaker->category_id,
            'name' => $sneaker->name,
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'price' => 4200000,
            'sale_price' => 3690000,
            'status' => 'active',
            'variants' => [
                [
                    'id' => $v1->id,
                    'color_id' => $color2->id,
                    'size_id' => $size3->id,
                    'stock' => 9,
                    'is_active' => '1',
                ],
                [
                    'id' => $v3->id,
                    'color_id' => $color1->id,
                    'size_id' => $size1->id,
                    'stock' => 6,
                    'is_active' => '1',
                ],
            ],
        ]);
        $swapRes->assertRedirect(route('admin.sneakers.index'))->assertSessionHas('ok');
        $this->assertCount(2, $sneaker->fresh()->variants);
    }

    // TC15: Replacing thumbnail deletes old physical file cleanly
    public function test_tc15_replacing_thumbnail_deletes_old_unused_file(): void
    {
        Storage::fake('public');

        $oldPath = UploadedFile::fake()->image('old-thumb.jpg')->store('sneakers', 'public');
        $sneaker = Sneaker::factory()->create(['thumbnail_path' => $oldPath]);
        Storage::disk('public')->assertExists($oldPath);

        $newThumb = UploadedFile::fake()->image('new-thumb.png');

        $this->actingAs($this->admin)
            ->put(route('admin.sneakers.update', $sneaker), [
                'brand_id' => $sneaker->brand_id,
                'category_id' => $sneaker->category_id,
                'name' => $sneaker->name,
                'slug' => $sneaker->slug,
                'style_code' => $sneaker->style_code,
                'gender' => $sneaker->gender,
                'fit_note' => $sneaker->fit_note,
                'price' => (int) $sneaker->price,
                'status' => $sneaker->status,
                'thumbnail' => $newThumb,
            ])
            ->assertRedirect(route('admin.sneakers.index'))
            ->assertSessionHas('ok');

        $sneaker->refresh();
        $this->assertNotSame($oldPath, $sneaker->thumbnail_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($sneaker->thumbnail_path);
    }

    // TC16: Deleting single gallery image removes DB row + file & guards cross-sneaker 404
    public function test_tc16_destroy_gallery_image_deletes_file_and_blocks_wrong_sneaker(): void
    {
        Storage::fake('public');

        $sneakerA = Sneaker::factory()->create();
        $sneakerB = Sneaker::factory()->create();

        $imgPath = UploadedFile::fake()->image('gallery-a.jpg')->store('sneakers/gallery', 'public');
        $image = SneakerImage::create([
            'sneaker_id' => $sneakerA->id,
            'image_path' => $imgPath,
            'sort_order' => 1,
        ]);

        // Cross-sneaker mismatch -> 404
        $this->actingAs($this->admin)
            ->delete(route('admin.sneakers.images.destroy', [$sneakerB, $image]))
            ->assertNotFound();
        Storage::disk('public')->assertExists($imgPath);

        // Correct sneaker -> deleted from DB and disk
        $this->actingAs($this->admin)
            ->delete(route('admin.sneakers.images.destroy', [$sneakerA, $image]))
            ->assertRedirect(route('admin.sneakers.edit', $sneakerA))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('sneaker_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($imgPath);
    }

    // TC17, TC18, TC19: Soft delete keeps files, restore recovers, forceDelete cleans unique files & protects shared files
    public function test_tc17_tc18_tc19_trash_restore_and_force_delete_lifecycle(): void
    {
        Storage::fake('public');

        $uniqueThumb = UploadedFile::fake()->image('unique-thumb.jpg')->store('sneakers', 'public');
        $uniqueGallery = UploadedFile::fake()->image('unique-gal.jpg')->store('sneakers/gallery', 'public');
        $sharedGallery = UploadedFile::fake()->image('shared-gal.jpg')->store('sneakers/gallery', 'public');

        $sneaker = Sneaker::factory()->create([
            'name' => 'Nike Trash Lifecycle',
            'thumbnail_path' => $uniqueThumb,
        ]);
        $otherSneaker = Sneaker::factory()->create();

        SneakerImage::create(['sneaker_id' => $sneaker->id, 'image_path' => $uniqueGallery, 'sort_order' => 1]);
        SneakerImage::create(['sneaker_id' => $sneaker->id, 'image_path' => $sharedGallery, 'sort_order' => 2]);
        SneakerImage::create(['sneaker_id' => $otherSneaker->id, 'image_path' => $sharedGallery, 'sort_order' => 1]);

        // TC17: Soft delete keeps files on disk and appears in trash
        $this->actingAs($this->admin)
            ->delete(route('admin.sneakers.destroy', $sneaker))
            ->assertRedirect(route('admin.sneakers.index'))
            ->assertSessionHas('ok');

        $this->assertSoftDeleted('sneakers', ['id' => $sneaker->id]);
        Storage::disk('public')->assertExists($uniqueThumb);
        Storage::disk('public')->assertExists($uniqueGallery);

        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.index', ['trash' => 1]))
            ->assertOk()
            ->assertSee('Nike Trash Lifecycle');

        // TC18: Restore brings sneaker back to active list
        $this->actingAs($this->admin)
            ->post(route('admin.sneakers.restore', $sneaker->id))
            ->assertRedirect(route('admin.sneakers.index', ['trash' => 1]))
            ->assertSessionHas('ok');

        $this->assertNotSoftDeleted('sneakers', ['id' => $sneaker->id]);

        // Soft delete again -> TC19: Force delete wipes unique files, protects shared file
        $this->actingAs($this->admin)->delete(route('admin.sneakers.destroy', $sneaker));

        $this->actingAs($this->admin)
            ->delete(route('admin.sneakers.force-delete', $sneaker->id))
            ->assertRedirect(route('admin.sneakers.index', ['trash' => 1]))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('sneakers', ['id' => $sneaker->id]);
        Storage::disk('public')->assertMissing($uniqueThumb);
        Storage::disk('public')->assertMissing($uniqueGallery);
        Storage::disk('public')->assertExists($sharedGallery);
    }

    // Edge cases: clear sale_price to null, remove all variants on update, filter inside trash, non-trashed 404 on restore/forceDelete
    public function test_additional_edge_cases_clear_sale_remove_all_variants_and_trash_guards(): void
    {
        $this->seed(CatalogSeeder::class);
        $color = Color::firstOrFail();
        $size = Size::firstOrFail();

        $sneaker = Sneaker::factory()->create([
            'name' => 'Nike Edge Case Runner',
            'style_code' => 'EDGE-001',
            'price' => 3000000,
            'sale_price' => 2500000,
        ]);
        SneakerVariant::create([
            'sneaker_id' => $sneaker->id,
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'EDGE-001-V1',
            'stock' => 5,
            'is_active' => true,
        ]);

        // 1. Active sneaker cannot be restored or force-deleted -> 404
        $this->actingAs($this->admin)->post(route('admin.sneakers.restore', $sneaker->id))->assertNotFound();
        $this->actingAs($this->admin)->delete(route('admin.sneakers.force-delete', $sneaker->id))->assertNotFound();

        // 2. Clear sale_price & remove all variants on update
        $this->actingAs($this->admin)
            ->put(route('admin.sneakers.update', $sneaker), [
                'brand_id' => $sneaker->brand_id,
                'category_id' => $sneaker->category_id,
                'name' => $sneaker->name,
                'slug' => $sneaker->slug,
                'style_code' => $sneaker->style_code,
                'gender' => $sneaker->gender,
                'fit_note' => $sneaker->fit_note,
                'price' => 3000000,
                'sale_price' => '',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.sneakers.index'))
            ->assertSessionHas('ok');

        $sneaker->refresh();
        $this->assertNull($sneaker->sale_price);
        $this->assertCount(0, $sneaker->variants);

        // 3. Soft-deleted sneaker returns 404 on show/edit & can be searched inside trash
        $this->actingAs($this->admin)->delete(route('admin.sneakers.destroy', $sneaker));
        $this->actingAs($this->admin)->get(route('admin.sneakers.show', $sneaker->id))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.sneakers.edit', $sneaker->id))->assertNotFound();
        $this->actingAs($this->admin)
            ->get(route('admin.sneakers.index', ['trash' => 1, 'kw' => 'EDGE-001']))
            ->assertOk()
            ->assertSee('Nike Edge Case Runner');
    }

    // Range bounds & slug preservation: negative/excessive price, sale_price, price_override, stock, absurd release_date
    public function test_input_range_bounds_reject_illogical_values_and_update_preserves_slug_when_name_unchanged(): void
    {
        $this->seed(CatalogSeeder::class);
        $color = Color::firstOrFail();
        $size = Size::firstOrFail();

        // Lower bounds (negative values & absurd past release date)
        $this->actingAs($this->admin)
            ->post(route('admin.sneakers.store'), [
                'name' => 'Nike Range Check',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'price' => -500000,
                'sale_price' => -100000,
                'release_date' => '1800-01-01',
                'status' => 'active',
                'variants' => [
                    [
                        'color_id' => $color->id,
                        'size_id' => $size->id,
                        'price_override' => -1000,
                        'stock' => -5,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'price',
                'sale_price',
                'release_date',
                'variants.0.price_override',
                'variants.0.stock',
            ]);

        // Upper bounds (exceeding 999,999,999 VND, 999,999 stock, and 2050-12-31 release date)
        $this->actingAs($this->admin)
            ->post(route('admin.sneakers.store'), [
                'name' => 'Nike Upper Bound Check',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'price' => 1000000000,
                'sale_price' => 1000000000,
                'release_date' => '2100-01-01',
                'status' => 'active',
                'variants' => [
                    [
                        'color_id' => $color->id,
                        'size_id' => $size->id,
                        'price_override' => 1000000000,
                        'stock' => 1000000,
                        'is_active' => '1',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'price',
                'sale_price',
                'release_date',
                'variants.0.price_override',
                'variants.0.stock',
            ]);

        // Updating without changing product name preserves existing slug
        $sneaker = Sneaker::factory()->create([
            'name' => 'Nike Air Force 1 Classic',
            'slug' => 'custom-preserved-af1-slug',
            'price' => 2800000,
            'status' => 'active',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.sneakers.update', $sneaker), [
                'brand_id' => $sneaker->brand_id,
                'category_id' => $sneaker->category_id,
                'name' => 'Nike Air Force 1 Classic',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'price' => 2900000,
                'release_date' => '2026-06-15',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.sneakers.index'))
            ->assertSessionHas('ok');

        $this->assertSame('custom-preserved-af1-slug', $sneaker->fresh()->slug);
    }
}
