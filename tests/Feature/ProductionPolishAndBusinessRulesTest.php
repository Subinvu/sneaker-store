<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionPolishAndBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private function createCatalogFixture(int $stock = 5): array
    {
        $brand = Brand::factory()->create(['name' => 'Nike', 'slug' => 'nike']);
        $category = Category::factory()->create(['name' => 'Lifestyle', 'slug' => 'lifestyle']);
        $color = Color::create(['name' => 'Trắng', 'slug' => 'trang', 'hex_code' => '#FFFFFF']);
        $size = Size::create([
            'eu_size' => '42',
            'us_size' => '8.5',
            'uk_size' => '7.5',
            'foot_length_cm' => 26.5,
            'sort_order' => 7,
        ]);

        $sneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Nike Air Force 1 Low White',
            'slug' => 'nike-air-force-1-low-white',
            'style_code' => 'CW2288-111',
            'price' => 2500000,
            'sale_price' => null,
            'status' => 'active',
        ]);

        $variant = SneakerVariant::create([
            'sneaker_id' => $sneaker->id,
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'CW2288-111-TRA-42',
            'stock' => $stock,
            'is_active' => true,
        ]);

        return compact('brand', 'category', 'color', 'size', 'sneaker', 'variant');
    }

    public function test_production_ui_has_no_academic_technical_or_hardcoded_demo_copy(): void
    {
        $fixture = $this->createCatalogFixture(5);
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create([
            'role' => 'customer',
            'address' => '256 Nguyễn Văn Cừ, Quận 5, TP.HCM',
        ]);

        // Footer trang chủ không lộ thông tin học phần / HUIT / tech stack
        $this->get(route('shop.home'))
            ->assertOk()
            ->assertDontSee('Thông tin học phần')
            ->assertDontSee('HUIT')
            ->assertDontSee('Laravel 12 · Bootstrap 5 · MySQL');

        // Giỏ hàng không hiển thị VD: SNEAKER10
        $this->actingAs($customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $fixture['variant']->id,
                'quantity' => 1,
            ])->assertOk();

        $this->actingAs($customer)
            ->get(route('shop.cart.index'))
            ->assertOk()
            ->assertDontSee('VD: SNEAKER10');

        // Checkout không có dòng 34 Tỉnh, không có (tùy chọn), không có CSDL, không tự điền cứng địa chỉ 3 cấp cũ
        $this->actingAs($customer)
            ->get(route('shop.checkout.index'))
            ->assertOk()
            ->assertDontSee('34 Tỉnh / Thành phố')
            ->assertDontSee('Đơn vị hành chính Việt Nam mới')
            ->assertDontSee('giao dịch CSDL')
            ->assertDontSee('(tùy chọn)')
            ->assertDontSee('256 Nguyễn Văn Cừ');

        // Admin Dashboard & Banners không lộ nhãn SQL / AJAX
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('SQL Aggregate')
            ->assertDontSee('GROUP BY · HAVING')
            ->assertDontSee('LEFT JOIN · IS NULL')
            ->assertDontSee('Chart.js');

        $this->actingAs($admin)
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertDontSee('Hiển thị (AJAX)');
    }

    public function test_checkout_and_order_pages_support_cod_only_without_qr(): void
    {
        $fixture = $this->createCatalogFixture(5);
        $customer = User::factory()->create(['role' => 'customer']);

        $order = Order::create([
            'order_code' => 'SNK-20261215-0099',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '0901234567',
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
            'order_status' => 'pending',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'sneaker_id' => $fixture['sneaker']->id,
            'variant_id' => $fixture['variant']->id,
            'sneaker_name_snapshot' => $fixture['sneaker']->name,
            'sku_snapshot' => $fixture['variant']->sku,
            'color_snapshot' => 'Trắng',
            'size_snapshot' => '42',
            'unit_price' => 2500000,
            'quantity' => 1,
            'line_total' => 2500000,
        ]);

        // Trang chi tiết đơn và trang đặt hàng thành công chỉ hiển thị COD, không hiển thị VietQR
        $this->actingAs($customer)
            ->get(route('shop.orders.show', $order))
            ->assertOk()
            ->assertSee('Thanh toán khi nhận hàng (COD)')
            ->assertDontSee('VietQR')
            ->assertDontSee('img.vietqr.io')
            ->assertDontSee('(tùy chọn)');

        $this->actingAs($customer)
            ->get(route('shop.checkout.success', $order))
            ->assertOk()
            ->assertDontSee('VietQR')
            ->assertDontSee('img.vietqr.io');
    }

    public function test_checkout_rejects_exhausted_coupon_and_cancel_restores_coupon_and_stock_status(): void
    {
        $fixture = $this->createCatalogFixture(1);
        $customer = User::factory()->create(['role' => 'customer']);

        $coupon = Coupon::create([
            'code' => 'LAST1',
            'discount_type' => 'fixed',
            'discount_value' => 200000,
            'min_order_amount' => 1000000,
            'usage_limit' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $fixture['variant']->id,
                'quantity' => 1,
            ])->assertOk();

        $this->actingAs($customer)
            ->postJson(route('shop.cart.coupon'), ['code' => 'LAST1'])
            ->assertOk();

        // Giả lập mã vừa hết lượt ngay trước lúc bấm đặt hàng -> phải chặn và KHÔNG tạo đơn nguyên giá
        $coupon->update(['used_count' => 1]);

        $this->actingAs($customer)->post(route('shop.checkout.store'), [
            'customer_name' => 'Nguyễn Khách',
            'customer_phone' => '0909123456',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'payment_method' => 'cod',
        ])->assertRedirect(route('shop.cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);

        // Mở lại 1 lượt, áp mã và đặt mua đôi cuối cùng -> sneaker tự chuyển out_of_stock
        $coupon->update(['used_count' => 0]);
        $this->actingAs($customer)
            ->postJson(route('shop.cart.coupon'), ['code' => 'LAST1'])
            ->assertOk();

        $this->actingAs($customer)->post(route('shop.checkout.store'), [
            'customer_name' => 'Nguyễn Khách',
            'customer_phone' => '0909123456',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(0, $fixture['variant']->fresh()->stock);
        $this->assertSame('out_of_stock', $fixture['sneaker']->fresh()->status);
        $this->assertSame(1, $coupon->fresh()->used_count);

        // PLP vẫn hiển thị mẫu giày kèm nhãn HẾT HÀNG
        $this->get(route('shop.products.index'))
            ->assertOk()
            ->assertSee($fixture['sneaker']->name)
            ->assertSee('HẾT HÀNG');

        // Hủy đơn -> hoàn kho, khôi phục sneaker active và hoàn lại lượt dùng coupon
        $this->actingAs($customer)
            ->post(route('shop.orders.cancel', $order))
            ->assertRedirect(route('shop.orders.show', $order));

        $this->assertSame(1, $fixture['variant']->fresh()->stock);
        $this->assertSame('active', $fixture['sneaker']->fresh()->status);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_locked_user_is_forced_out_on_shop_and_ajax_routes(): void
    {
        $fixture = $this->createCatalogFixture(5);
        $lockedCustomer = User::factory()->create([
            'role' => 'customer',
            'is_active' => false,
        ]);

        // Khách vãng lai vẫn truy cập các trang bán hàng bình thường
        $this->get(route('shop.home'))->assertOk();
        $this->get(route('shop.products.index'))->assertOk();
        $this->get(route('shop.products.show', $fixture['sneaker']->slug))->assertOk();

        // Tài khoản bị khóa bị đá ngay ra /login ở cả trang công khai (trang chủ, danh sách, chi tiết)
        foreach ([
            route('shop.home'),
            route('shop.products.index'),
            route('shop.products.show', $fixture['sneaker']->slug),
            route('shop.orders.index'),
        ] as $url) {
            $this->actingAs($lockedCustomer)
                ->get($url)
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors('email');

            $this->assertGuest();
        }

        // Các yêu cầu AJAX (thêm giỏ, yêu thích, tìm kiếm) đều trả 403 kèm redirect về /login và flash error
        $this->actingAs($lockedCustomer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $fixture['variant']->id,
                'quantity' => 1,
            ])
            ->assertForbidden()
            ->assertJson([
                'ok' => false,
                'locked' => true,
                'redirect' => route('login'),
            ])
            ->assertSessionHas('error');

        $this->assertGuest();

        $this->actingAs($lockedCustomer)
            ->postJson(route('shop.wishlist.toggle', $fixture['sneaker']->id))
            ->assertForbidden()
            ->assertJson([
                'ok' => false,
                'locked' => true,
                'redirect' => route('login'),
            ])
            ->assertSessionHas('error');

        $this->assertGuest();

        $this->actingAs($lockedCustomer)
            ->getJson(route('api.sneakers.search', ['q' => 'Nike']))
            ->assertForbidden()
            ->assertJson([
                'ok' => false,
                'locked' => true,
                'redirect' => route('login'),
            ]);

        $this->assertGuest();
    }

    public function test_strict_verified_purchase_review_blocks_non_buyers_and_warns_hidden_reviews(): void
    {
        $fixture = $this->createCatalogFixture(5);
        $nonBuyer = User::factory()->create(['role' => 'customer']);
        $buyer = User::factory()->create(['role' => 'customer']);

        // Người chưa mua bị chặn gửi đánh giá và không thấy form trên PDP
        $this->actingAs($nonBuyer)
            ->get(route('shop.products.show', $fixture['sneaker']->slug))
            ->assertOk()
            ->assertSee('Chỉ khách hàng đã mua và hoàn thành đơn hàng')
            ->assertDontSee('Gửi đánh giá');

        $this->actingAs($nonBuyer)
            ->post(route('shop.reviews.store', $fixture['sneaker']->id), [
                'rating' => 5,
                'comment' => 'Chưa mua nhưng thử đánh giá',
            ])
            ->assertRedirect(route('shop.products.show', $fixture['sneaker']->slug) . '#reviews')
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reviews', 0);

        // Người có đơn completed được đánh giá; nếu bị ẩn thì thấy cảnh báo chờ duyệt
        $order = Order::create([
            'order_code' => 'SNK-20261215-0100',
            'user_id' => $buyer->id,
            'customer_name' => $buyer->name,
            'customer_phone' => '0901234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'subtotal' => 2500000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 2500000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'sneaker_id' => $fixture['sneaker']->id,
            'variant_id' => $fixture['variant']->id,
            'sneaker_name_snapshot' => $fixture['sneaker']->name,
            'sku_snapshot' => $fixture['variant']->sku,
            'color_snapshot' => 'Trắng',
            'size_snapshot' => '42',
            'unit_price' => 2500000,
            'quantity' => 1,
            'line_total' => 2500000,
        ]);

        $this->actingAs($buyer)
            ->post(route('shop.reviews.store', $fixture['sneaker']->id), [
                'rating' => 5,
                'fit_feedback' => 'true_to_size',
                'comment' => 'Đôi giày rất tốt.',
            ])
            ->assertSessionHas('ok');

        $review = Review::firstOrFail();
        $review->update(['is_approved' => false]);

        $this->actingAs($buyer)
            ->get(route('shop.products.show', $fixture['sneaker']->slug))
            ->assertOk()
            ->assertSee('đang tạm ẩn và chờ kiểm duyệt hiển thị');
    }

    public function test_profile_deletion_blocks_admin_and_customer_with_active_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'customer']);

        // Admin không được tự xóa trên /profile
        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Xóa tài khoản của tôi');

        $this->actingAs($admin)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');

        $this->assertNotNull($admin->fresh());

        // Khách đang có đơn pending không được xóa tài khoản
        $order = Order::create([
            'order_code' => 'SNK-20261215-0101',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '0901234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'subtotal' => 2500000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total_amount' => 2500000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');

        $this->assertNotNull($customer->fresh());

        // Sau khi đơn đã completed -> được phép xóa tài khoản bình thường
        $order->update(['order_status' => 'completed', 'payment_status' => 'paid']);

        $this->actingAs($customer)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertNull($customer->fresh());
    }

    public function test_admin_payment_guards_dashboard_revenue_sync_and_cart_qty_cap(): void
    {
        $fixture = $this->createCatalogFixture(15);
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'customer']);

        // 1. Giới hạn tối đa 10 đôi mỗi phiên bản ở cả add & update (và không dùng cụm "trong kho")
        $this->actingAs($customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $fixture['variant']->id,
                'quantity' => 11,
            ])
            ->assertUnprocessable();

        $this->actingAs($customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $fixture['variant']->id,
                'quantity' => 6,
            ])->assertOk();

        $this->actingAs($customer)
            ->postJson(route('shop.cart.add'), [
                'variant_id' => $fixture['variant']->id,
                'quantity' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonFragment(['ok' => false]);

        // Khi tồn kho giảm xuống thấp hơn số trong giỏ -> /checkout chặn và đẩy về /cart
        $fixture['variant']->update(['stock' => 2]);
        $this->actingAs($customer)
            ->get(route('shop.checkout.index'))
            ->assertRedirect(route('shop.cart.index'))
            ->assertSessionHas('error');

        // 2. Chặn cập nhật payment_status bất hợp lý ở Admin
        $order = Order::create([
            'order_code' => 'SNK-20261215-0102',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '0901234567',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'subtotal' => 2500000,
            'discount_amount' => 300000,
            'shipping_fee' => 0,
            'total_amount' => 2200000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'sneaker_id' => $fixture['sneaker']->id,
            'variant_id' => $fixture['variant']->id,
            'sneaker_name_snapshot' => $fixture['sneaker']->name,
            'sku_snapshot' => $fixture['variant']->sku,
            'color_snapshot' => 'Trắng',
            'size_snapshot' => '42',
            'unit_price' => 2500000,
            'quantity' => 1,
            'line_total' => 2500000,
        ]);

        // Không cho chuyển refunded khi đơn không hủy
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'order_status' => 'completed',
                'payment_status' => 'refunded',
            ])
            ->assertSessionHas('error');

        // Không cho hạ đơn completed + paid về unpaid
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'order_status' => 'completed',
                'payment_status' => 'unpaid',
            ])
            ->assertSessionHas('error');

        $this->assertSame('paid', $order->fresh()->payment_status);

        // 3. Dashboard: doanh thu 14 ngày khớp với total_amount sau giảm giá (2.200.000) & bỏ qua sản phẩm đã xóa mềm ở cảnh báo tồn kho
        $trashedSneaker = Sneaker::factory()->create(['name' => 'Giày Xóa Mềm Tồn Thấp', 'status' => 'active']);
        SneakerVariant::create([
            'sneaker_id' => $trashedSneaker->id,
            'color_id' => $fixture['color']->id,
            'size_id' => $fixture['size']->id,
            'sku' => 'TRASHED-LOW-42',
            'stock' => 1,
            'is_active' => true,
        ]);
        $trashedSneaker->delete();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalRevenue', 2200000)
            ->assertViewHas('revenue14DaysTotal', 2200000)
            ->assertDontSee('TRASHED-LOW-42');
    }

    public function test_guest_checkout_redirect_restock_auto_reopen_cart_dedup_and_brand_count_sync(): void
    {
        $fixture = $this->createCatalogFixture(0);
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'customer']);

        // 1. Admin nhập thêm hàng cho sản phẩm đang out_of_stock (tồn = 0 -> 8) -> tự mở bán lại (active)
        $fixture['sneaker']->update(['status' => 'out_of_stock']);

        // Trước khi mở bán lại, số đếm hãng trên Trang chủ và /sneakers phải khớp nhau (đều = 1)
        $this->get(route('shop.home'))
            ->assertOk()
            ->assertViewHas('brands', fn ($brands) => (int) $brands->firstWhere('slug', 'nike')?->sneakers_count === 1);

        $this->get(route('shop.products.index'))
            ->assertOk()
            ->assertViewHas('brands', fn ($brands) => (int) $brands->firstWhere('slug', 'nike')?->sneakers_count === 1);

        $this->actingAs($admin)->put(route('admin.sneakers.update', $fixture['sneaker']), [
            'brand_id' => $fixture['brand']->id,
            'category_id' => $fixture['category']->id,
            'name' => $fixture['sneaker']->name,
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'price' => 2500000,
            'status' => 'out_of_stock',
            'variants' => [
                [
                    'id' => $fixture['variant']->id,
                    'color_id' => $fixture['color']->id,
                    'size_id' => $fixture['size']->id,
                    'stock' => 8,
                    'is_active' => 1,
                ],
            ],
        ])->assertRedirect(route('admin.sneakers.index'));

        $this->assertSame('active', $fixture['sneaker']->fresh()->status);

        // 2. Thêm thêm 1 size khác cho cùng mẫu giày -> khối gợi ý trên Giỏ hàng không lặp trùng sneaker_id
        $size43 = Size::create([
            'eu_size' => '43',
            'us_size' => '9.5',
            'uk_size' => '8.5',
            'foot_length_cm' => 27.5,
            'sort_order' => 8,
        ]);
        SneakerVariant::create([
            'sneaker_id' => $fixture['sneaker']->id,
            'color_id' => $fixture['color']->id,
            'size_id' => $size43->id,
            'sku' => 'CW2288-111-TRA-43',
            'stock' => 20,
            'is_active' => true,
        ]);

        // 3. Khách chưa đăng nhập thêm vào giỏ -> nút trên giỏ hàng trỏ tới /checkout -> đăng nhập xong đi thẳng về /checkout
        auth()->logout();
        $this->postJson(route('shop.cart.add'), [
            'variant_id' => $fixture['variant']->id,
            'quantity' => 1,
        ])->assertOk();

        $this->get(route('shop.cart.index'))
            ->assertOk()
            ->assertSee('href="' . route('shop.checkout.index') . '"', false)
            ->assertDontSee('· Tồn ')
            ->assertViewHas('quickVariants', fn ($qv) => $qv->pluck('sneaker_id')->unique()->count() === $qv->count());

        $this->get(route('shop.checkout.index'))->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('shop.checkout.index'));
    }

    public function test_customer_can_use_each_coupon_only_once_unless_previous_order_is_cancelled(): void
    {
        $fixture = $this->createCatalogFixture(10);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        Coupon::create([
            'code' => 'ONCE200',
            'discount_type' => 'fixed',
            'discount_value' => 200000,
            'min_order_amount' => 1000000,
            'usage_limit' => 50,
            'used_count' => 0,
            'is_active' => true,
        ]);

        // Khách A dùng mã ONCE200 cho đơn 1 -> thành công
        $this->actingAs($customerA)->postJson(route('shop.cart.add'), [
            'variant_id' => $fixture['variant']->id,
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($customerA)->postJson(route('shop.cart.coupon'), ['code' => 'ONCE200'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->actingAs($customerA)->post(route('shop.checkout.store'), [
            'customer_name' => 'Nguyễn Khách A',
            'customer_phone' => '0909123456',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $orderA = Order::where('user_id', $customerA->id)->firstOrFail();

        // Khách A thử nhập lại mã ONCE200 ở giỏ mới -> bị chặn
        $this->actingAs($customerA)->postJson(route('shop.cart.add'), [
            'variant_id' => $fixture['variant']->id,
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($customerA)->postJson(route('shop.cart.coupon'), ['code' => 'ONCE200'])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'message' => 'Bạn đã sử dụng mã giảm giá ONCE200 trước đó.',
            ]);

        // Dù gắn sẵn coupon_code vào session để gửi thẳng checkout vẫn bị OrderService chặn
        $this->actingAs($customerA)->withSession(['coupon_code' => 'ONCE200'])
            ->post(route('shop.checkout.store'), [
                'customer_name' => 'Nguyễn Khách A',
                'customer_phone' => '0909123456',
                'province' => 'Thành phố Hồ Chí Minh',
                'ward' => 'Phường Tây Thạnh',
                'address_detail' => '140 Lê Trọng Tấn',
                'payment_method' => 'cod',
            ])
            ->assertRedirect(route('shop.cart.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, Order::where('user_id', $customerA->id)->count());

        // Khách B vẫn dùng được mã ONCE200 bình thường
        $this->actingAs($customerB)->postJson(route('shop.cart.add'), [
            'variant_id' => $fixture['variant']->id,
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($customerB)->postJson(route('shop.cart.coupon'), ['code' => 'ONCE200'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        // Khi Khách A hủy đơn cũ -> Khách A được dùng lại mã ONCE200
        $this->actingAs($customerA)->post(route('shop.orders.cancel', $orderA))
            ->assertRedirect(route('shop.orders.show', $orderA));

        $this->actingAs($customerA)->postJson(route('shop.cart.coupon'), ['code' => 'ONCE200'])
            ->assertOk()
            ->assertJson(['ok' => true]);
    }
}
