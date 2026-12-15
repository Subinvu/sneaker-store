<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Review;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullSystemIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kịch bản End-to-End xuyên suốt 5 thành viên:
     * TV 3 (Admin tạo Brand/Category/Coupon) -> TV 2 (Admin tạo Sneaker + Biến thể + Ảnh)
     * -> TV 4 (Khách tìm kiếm live, lọc PLP, mở PDP, thả tim Wishlist)
     * -> TV 5 (Khách thêm giỏ AJAX, áp Coupon, Checkout trừ kho, Admin chốt đơn COD -> paid)
     * -> TV 4 (Khách gửi đánh giá nhận badge "Đã mua hàng")
     * -> TV 3 (Admin ẩn đánh giá vi phạm qua AJAX; khách sửa lại vẫn không thể tự bỏ ẩn; Dashboard cập nhật doanh thu).
     */
    public function test_end_to_end_journey_across_all_five_modules(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create([
            'name' => 'Khách Tích Hợp',
            'email' => 'e2e@sneakerhub.vn',
            'phone' => '0909888777',
            'role' => 'customer',
        ]);

        $color = Color::create(['name' => 'Trắng', 'slug' => 'trang', 'hex_code' => '#FFFFFF']);
        $size = Size::create([
            'eu_size' => '42',
            'us_size' => '8.5',
            'uk_size' => '7.5',
            'foot_length_cm' => 26.5,
            'sort_order' => 7,
        ]);

        // 1. [TV 3] Admin tạo Brand, Category & Coupon
        $this->actingAs($admin)->post(route('admin.brands.store'), [
            'name' => 'New Balance',
            'slug' => 'new-balance',
            'description' => 'Hãng giày thể thao cao cấp',
        ])->assertRedirect(route('admin.brands.index'));

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Retro Runner',
            'slug' => 'retro-runner',
        ])->assertRedirect(route('admin.categories.index'));

        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'E2E10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 2000000,
            'max_discount_amount' => 300000,
            'usage_limit' => 20,
            'is_active' => 1,
        ])->assertRedirect(route('admin.coupons.index'));

        $brand = Brand::where('slug', 'new-balance')->firstOrFail();
        $category = Category::where('slug', 'retro-runner')->firstOrFail();
        $coupon = Coupon::where('code', 'E2E10')->firstOrFail();

        // 2. [TV 2] Admin tạo Sneaker + Thumbnail + Biến thể tồn kho 6 đôi (toàn bộ mã tự sinh)
        $this->actingAs($admin)->post(route('admin.sneakers.store'), [
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'New Balance 550 White Grey',
            'silhouette' => '550',
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'price' => 3000000,
            'sale_price' => '',
            'status' => 'active',
            'is_featured' => 1,
            'thumbnail' => UploadedFile::fake()->image('nb550.jpg', 600, 450),
            'variants' => [
                [
                    'color_id' => $color->id,
                    'size_id' => $size->id,
                    'price_override' => '',
                    'stock' => 6,
                    'is_active' => 1,
                ],
            ],
        ])->assertRedirect(route('admin.sneakers.index'));

        $sneaker = Sneaker::where('slug', 'new-balance-550-white-grey')->firstOrFail();
        $variant = SneakerVariant::where('sneaker_id', $sneaker->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^NB-\d{4}-\d{4}$/', $sneaker->style_code);
        $this->assertSame("{$sneaker->style_code}-TRA-42", $variant->sku);

        // 3. [TV 4] Khách tìm thấy qua Live Search, PLP, mở PDP và thả tim Wishlist
        $this->getJson(route('api.sneakers.search', ['q' => $sneaker->style_code]))
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'New Balance 550 White Grey',
                'brand' => 'New Balance',
                'style_code' => $sneaker->style_code,
            ]);

        $this->get(route('shop.products.index', ['brand' => 'new-balance', 'size' => $size->id]))
            ->assertOk()
            ->assertSee('New Balance 550 White Grey');

        $this->actingAs($customer)
            ->get(route('shop.products.show', $sneaker->slug))
            ->assertOk()
            ->assertSee('New Balance 550 White Grey')
            ->assertSee('Chưa có đánh giá');

        $this->actingAs($customer)
            ->postJson(route('shop.wishlist.toggle', $sneaker->id))
            ->assertOk()
            ->assertJson(['ok' => true, 'favorited' => true]);

        // 4. [TV 5] Khách bấm thêm vào giỏ từ PDP (contract POST /cart/add), áp mã E2E10 và Checkout COD
        $this->actingAs($customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'cart_count' => 1, 'subtotal' => 3000000]);

        $this->actingAs($customer)
            ->postJson(route('shop.cart.coupon'), ['code' => 'E2E10'])
            ->assertOk()
            ->assertJson(['ok' => true, 'discount' => 300000, 'total' => 2700000]);

        $this->actingAs($customer)->post(route('shop.checkout.store'), [
            'customer_name' => 'Khách Tích Hợp',
            'customer_phone' => '0909888777',
            'customer_email' => 'e2e@sneakerhub.vn',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(5, $variant->fresh()->stock); // 6 - 1 = 5
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(2700000, (int) $order->total_amount);

        // 5. [TV 5 Admin] Chốt đơn tuần tự đến completed (chọn hãng ship tự cấp mã vận đơn + đối soát COD -> paid)
        $this->actingAs($admin)->put(route('admin.orders.update', $order), [
            'order_status' => 'confirmed',
            'payment_status' => 'unpaid',
        ])->assertRedirect(route('admin.orders.show', $order));

        $this->actingAs($admin)->put(route('admin.orders.update', $order), [
            'order_status' => 'shipping',
            'payment_status' => 'unpaid',
            'shipping_carrier' => 'ghn',
        ])->assertRedirect(route('admin.orders.show', $order));

        $this->actingAs($admin)->put(route('admin.orders.update', $order), [
            'order_status' => 'completed',
            'payment_status' => 'unpaid',
            'cod_reconciled' => '1',
        ])->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('completed', $order->order_status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertMatchesRegularExpression('/^GHN-\d{8}-\d{4}$/', (string) $order->tracking_code);
        $this->assertSame('admin_reconciled', $order->completion_source);

        // 6. [TV 4] Khách đánh giá sản phẩm -> tự động gắn verified order_id ("Đã mua hàng")
        $this->actingAs($customer)->post(route('shop.reviews.store', $sneaker->id), [
            'rating' => 5,
            'fit_feedback' => 'true_to_size',
            'comment' => 'Đôi NB 550 rất đẹp và êm chân.',
        ])->assertRedirect(route('shop.products.show', $sneaker->slug) . '#reviews');

        $review = Review::where('user_id', $customer->id)->where('sneaker_id', $sneaker->id)->firstOrFail();
        $this->assertSame($order->id, $review->order_id);
        $this->assertTrue($review->is_approved);

        // 7. [TV 3] Admin ẩn đánh giá qua AJAX -> khách gửi sửa lại KHÔNG thể tự bật hiển thị lại
        $this->actingAs($admin)
            ->patchJson(route('admin.reviews.toggle', $review))
            ->assertOk()
            ->assertJson(['ok' => true, 'is_approved' => false]);

        $this->actingAs($customer)->post(route('shop.reviews.store', $sneaker->id), [
            'rating' => 5,
            'fit_feedback' => 'true_to_size',
            'comment' => 'Thử tự bỏ ẩn',
        ])->assertRedirect(route('shop.products.show', $sneaker->slug) . '#reviews');

        $this->assertFalse($review->fresh()->is_approved);

        // 8. [TV 3 Dashboard] Dashboard hiển thị doanh thu đơn hàng vừa tạo không lỗi
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($order->order_code)
            ->assertSee('New Balance 550 White Grey');
        // 9. Kiểm tra trang đăng nhập có nút hiện/ẩn mật khẩu
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-toggle-password="password"', false);
    }

    public function test_mid_section_banner_syncs_between_admin_ajax_toggle_and_homepage(): void
    {
        $admin = User::factory()->admin()->create();

        $midBanner = Banner::create([
            'title' => 'Mid-Season Spotlight Banner',
            'subtitle' => 'Ưu đãi giữa trang chủ',
            'image_path' => 'banners/promo-sale.jpg',
            'link_url' => '/sneakers?sale=1',
            'button_text' => 'Xem ưu đãi',
            'position' => 'mid_section',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Khi bật -> hiển thị trên trang chủ
        $this->get(route('shop.home'))
            ->assertOk()
            ->assertSee('Mid-Season Spotlight Banner');

        // Admin tắt bằng AJAX -> trang chủ tự ẩn ngay
        $this->actingAs($admin)
            ->patchJson(route('admin.banners.toggle', $midBanner))
            ->assertOk()
            ->assertJson(['ok' => true, 'is_active' => false]);

        $this->get(route('shop.home'))
            ->assertOk()
            ->assertDontSee('Mid-Season Spotlight Banner');
    }
}
