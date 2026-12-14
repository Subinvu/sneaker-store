<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_plp_renders_and_filters_by_brand_color_size_and_price(): void
    {
        $nike = Brand::factory()->create(['name' => 'Nike', 'slug' => 'nike']);
        $adidas = Brand::factory()->create(['name' => 'Adidas', 'slug' => 'adidas']);
        $category = Category::factory()->create(['name' => 'Lifestyle', 'slug' => 'lifestyle']);

        $white = Color::create(['name' => 'Trắng', 'slug' => 'trang', 'hex_code' => '#FFFFFF']);
        $black = Color::create(['name' => 'Đen', 'slug' => 'den', 'hex_code' => '#111827']);
        $size42 = Size::create(['eu_size' => '42', 'us_size' => '8.5', 'uk_size' => '7.5', 'foot_length_cm' => 26.5, 'sort_order' => 7]);
        $size40 = Size::create(['eu_size' => '40', 'us_size' => '7.0', 'uk_size' => '6.0', 'foot_length_cm' => 25.0, 'sort_order' => 5]);

        $match = Sneaker::factory()->create([
            'brand_id' => $nike->id,
            'category_id' => $category->id,
            'name' => 'Nike Air Force 1 White',
            'slug' => 'nike-air-force-1-white',
            'style_code' => 'CW2288-111',
            'price' => 2900000,
            'sale_price' => 2600000,
            'status' => 'active',
        ]);

        SneakerVariant::create([
            'sneaker_id' => $match->id,
            'color_id' => $white->id,
            'size_id' => $size42->id,
            'sku' => 'CW2288-111-W-42',
            'stock' => 5,
            'is_active' => true,
        ]);

        $other = Sneaker::factory()->create([
            'brand_id' => $adidas->id,
            'category_id' => $category->id,
            'name' => 'Adidas Samba Black',
            'slug' => 'adidas-samba-black',
            'style_code' => 'B75807',
            'price' => 4500000,
            'sale_price' => null,
            'status' => 'active',
        ]);

        SneakerVariant::create([
            'sneaker_id' => $other->id,
            'color_id' => $black->id,
            'size_id' => $size40->id,
            'sku' => 'B75807-B-40',
            'stock' => 4,
            'is_active' => true,
        ]);

        $response = $this->get(route('shop.products.index', [
            'brand' => 'nike',
            'color' => 'trang',
            'size' => $size42->id,
            'min_price' => 2000000,
            'max_price' => 3000000,
        ]));

        $response->assertOk();
        $response->assertSee('Nike Air Force 1 White');
        $response->assertDontSee('Adidas Samba Black');
    }

    public function test_plp_pagination_preserves_query_filters(): void
    {
        $brand = Brand::factory()->create(['name' => 'Nike', 'slug' => 'nike']);
        $category = Category::factory()->create();

        Sneaker::factory()->count(15)->create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'status' => 'active',
        ]);

        $response = $this->get(route('shop.products.index', ['brand' => 'nike', 'page' => 2]));

        $response->assertOk();
        $response->assertSee('brand=nike');
    }

    public function test_live_search_api_returns_expected_json_contract(): void
    {
        $brand = Brand::factory()->create(['name' => 'Nike', 'slug' => 'nike']);
        $sneaker = Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'name' => 'Nike Dunk Low Panda',
            'slug' => 'nike-dunk-low-panda',
            'style_code' => 'DD1391-100',
            'price' => 3190000,
            'sale_price' => 2890000,
            'status' => 'active',
        ]);

        Sneaker::factory()->create([
            'brand_id' => $brand->id,
            'name' => 'Nike Dunk Draft Hidden',
            'slug' => 'nike-dunk-draft-hidden',
            'status' => 'draft',
        ]);

        $response = $this->getJson(route('api.sneakers.search', ['q' => 'Dunk']));

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'name' => $sneaker->name,
                'brand' => 'Nike',
                'style_code' => 'DD1391-100',
                'price_formatted' => '2.890.000 ₫',
                'url' => route('shop.products.show', $sneaker->slug),
            ]);
    }

    public function test_pdp_displays_active_sneaker_and_hides_draft(): void
    {
        $size = Size::create(['eu_size' => '41', 'us_size' => '8.0', 'uk_size' => '7.0', 'foot_length_cm' => 26.0, 'sort_order' => 6]);
        $color = Color::create(['name' => 'Trắng', 'slug' => 'trang', 'hex_code' => '#FFFFFF']);

        $active = Sneaker::factory()->create([
            'name' => 'Air Jordan 1 Low',
            'slug' => 'air-jordan-1-low',
            'status' => 'active',
        ]);

        SneakerVariant::create([
            'sneaker_id' => $active->id,
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'AJ1-LOW-41',
            'stock' => 2,
            'is_active' => true,
        ]);

        $draft = Sneaker::factory()->create([
            'slug' => 'draft-sneaker',
            'status' => 'draft',
        ]);

        $this->get(route('shop.products.show', $active->slug))
            ->assertOk()
            ->assertSee('Air Jordan 1 Low')
            ->assertSee('Bảng quy đổi Size');

        $this->get(route('shop.products.show', $draft->slug))
            ->assertNotFound();
    }

    public function test_wishlist_requires_auth_and_toggles_via_ajax(): void
    {
        $sneaker = Sneaker::factory()->create(['status' => 'active', 'name' => 'Wishlist Test Shoe']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->postJson(route('shop.wishlist.toggle', $sneaker->id))
            ->assertUnauthorized();

        $this->actingAs($customer)
            ->postJson(route('shop.wishlist.toggle', $sneaker->id))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'favorited' => true,
            ]);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $customer->id,
            'sneaker_id' => $sneaker->id,
        ]);

        $this->actingAs($customer)
            ->get(route('shop.wishlist.index'))
            ->assertOk()
            ->assertSee('Wishlist Test Shoe');

        $this->actingAs($customer)
            ->postJson(route('shop.wishlist.toggle', $sneaker->id))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'favorited' => false,
            ]);

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $customer->id,
            'sneaker_id' => $sneaker->id,
        ]);
    }

    public function test_customer_can_submit_and_update_review_with_verified_purchase_order(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $sneaker = Sneaker::factory()->create(['slug' => 'review-test-shoe', 'status' => 'active']);

        $order = Order::create([
            'order_code' => 'SNK-20261214-0001',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '0901234567',
            'customer_email' => $customer->email,
            'province' => 'TP.HCM',
            'district' => 'Quận 1',
            'ward' => 'Phường Bến Nghé',
            'address_detail' => '123 Lê Lợi',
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
            'sneaker_id' => $sneaker->id,
            'variant_id' => null,
            'sneaker_name_snapshot' => $sneaker->name,
            'sku_snapshot' => $sneaker->style_code,
            'color_snapshot' => 'Trắng',
            'size_snapshot' => '42',
            'unit_price' => 2500000,
            'quantity' => 1,
            'line_total' => 2500000,
        ]);

        // Validation failure check
        $this->actingAs($customer)
            ->post(route('shop.reviews.store', $sneaker->id), [
                'rating' => 6,
            ])
            ->assertSessionHasErrors('rating');

        // Valid submission attaches verified order_id
        $this->actingAs($customer)
            ->post(route('shop.reviews.store', $sneaker->id), [
                'rating' => 5,
                'fit_feedback' => 'true_to_size',
                'comment' => 'Giày rất êm và đúng chuẩn.',
            ])
            ->assertRedirect(route('shop.products.show', $sneaker->slug) . '#reviews');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $customer->id,
            'sneaker_id' => $sneaker->id,
            'order_id' => $order->id,
            'rating' => 5,
            'fit_feedback' => 'true_to_size',
        ]);

        // Re-submitting updates existing review instead of duplicating
        $this->actingAs($customer)
            ->post(route('shop.reviews.store', $sneaker->id), [
                'rating' => 4,
                'fit_feedback' => 'runs_small',
                'comment' => 'Đi vài hôm thấy hơi ôm ngang.',
            ])
            ->assertRedirect(route('shop.products.show', $sneaker->slug) . '#reviews');

        $this->assertSame(1, Review::where('user_id', $customer->id)->where('sneaker_id', $sneaker->id)->count());
        $this->assertDatabaseHas('reviews', [
            'user_id' => $customer->id,
            'sneaker_id' => $sneaker->id,
            'rating' => 4,
            'fit_feedback' => 'runs_small',
        ]);
    }
}
