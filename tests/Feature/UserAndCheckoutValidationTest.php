<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAndCheckoutValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createCartForUser(User $user): SneakerVariant
    {
        $brand = Brand::create(['name' => 'Nike Test', 'slug' => 'nike-test']);
        $category = Category::create(['name' => 'Lifestyle Test', 'slug' => 'lifestyle-test']);
        $color = Color::create(['name' => 'Trắng', 'slug' => 'trang-test', 'hex_code' => '#FFFFFF']);
        $size = Size::create(['eu_size' => '41', 'us_size' => '8', 'uk_size' => '7', 'foot_length_cm' => 26.0, 'sort_order' => 1]);

        $sneaker = Sneaker::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Nike Air Force 1 Validation Test',
            'slug' => 'nike-af1-validation-test',
            'style_code' => 'VAL-001',
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'price' => 2500000,
            'status' => 'active',
        ]);

        $variant = SneakerVariant::create([
            'sneaker_id' => $sneaker->id,
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'VAL-001-TRA-41',
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post('/cart/add', [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        return $variant;
    }

    public function test_register_rejects_invalid_email_without_tld_and_invalid_name(): void
    {
        $response = $this->post('/register', [
            'name' => '123456',
            'email' => 'abc@xyz',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors(['name', 'email']);
        $this->assertGuest();
    }

    public function test_register_rejects_punctuation_only_name(): void
    {
        $response = $this->post('/register', [
            'name' => '.....',
            'email' => 'valid@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertGuest();
    }

    public function test_register_normalizes_uppercase_email_and_blocks_duplicate_email(): void
    {
        $first = $this->post('/register', [
            'name' => '  Vũ   Minh Quân  ',
            'email' => '  MinhQuan@Gmail.COM ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $first->assertSessionHasNoErrors();
        $user = User::where('email', 'minhquan@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Vũ Minh Quân', $user->name);

        auth()->logout();

        $duplicate = $this->post('/register', [
            'name' => 'Người Dùng Hai',
            'email' => 'MINHQUAN@GMAIL.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $duplicate->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', 'minhquan@gmail.com')->count());
    }

    public function test_login_accepts_uppercase_email_via_normalization(): void
    {
        User::factory()->create([
            'email' => 'khachhang@sneakerhub.vn',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => '  KhachHang@SneakerHub.VN ',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertSessionHasNoErrors();
    }

    public function test_profile_rejects_invalid_vietnam_phone_numbers_and_bad_address(): void
    {
        $user = User::factory()->create();

        $invalidPhones = [
            '........',
            '--------',
            '0000000000',
            '0123456789',
            '0301234567',
            '0501234567',
            '0711234567',
            '0801234567',
            '091234567',
            '09123456789',
            '0912abc678',
        ];

        foreach ($invalidPhones as $badPhone) {
            $res = $this->actingAs($user)->patch('/profile', [
                'name' => 'Nguyễn Văn Khách',
                'email' => $user->email,
                'phone' => $badPhone,
            ]);

            $res->assertSessionHasErrors('phone', "Expected phone '{$badPhone}' to fail validation.");
        }

        $badAddrRes = $this->actingAs($user)->patch('/profile', [
            'name' => 'Nguyễn Văn Khách',
            'email' => $user->email,
            'address' => '.....',
        ]);
        $badAddrRes->assertSessionHasErrors('address');
    }

    public function test_profile_normalizes_valid_vietnam_phone_formats(): void
    {
        $user = User::factory()->create();

        $res1 = $this->actingAs($user)->patch('/profile', [
            'name' => 'Nguyễn Văn Khách',
            'email' => 'KhachMoi@Gmail.COM',
            'phone' => '+84 912.345-678',
            'address' => '140 Lê Trọng Tấn, TP.HCM',
        ]);

        $res1->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('khachmoi@gmail.com', $user->email);
        $this->assertSame('0912345678', $user->phone);

        // Kiểm tra đầu số MVNO hợp lệ (Wintel 055, iTel 087)
        foreach (['0551234567', '0879876543', '0381234567', '0701234567'] as $validPhone) {
            $res = $this->actingAs($user)->patch('/profile', [
                'name' => 'Nguyễn Văn Khách',
                'email' => $user->email,
                'phone' => $validPhone,
            ]);
            $res->assertSessionHasNoErrors();
        }
    }

    public function test_profile_blocks_changing_email_to_another_users_email(): void
    {
        User::factory()->create(['email' => 'existing@gmail.com']);
        $user = User::factory()->create(['email' => 'other@gmail.com']);

        $res = $this->actingAs($user)->patch('/profile', [
            'name' => 'Người Dùng Khác',
            'email' => 'EXISTING@GMAIL.COM',
        ]);

        $res->assertSessionHasErrors('email');
    }

    public function test_checkout_rejects_garbage_phone_email_name_and_short_address(): void
    {
        $user = User::factory()->create();
        $this->createCartForUser($user);

        $res = $this->actingAs($user)->post('/checkout', [
            'customer_name' => '@@@',
            'customer_phone' => '........',
            'customer_email' => 'khongcoduoi@gmail',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => 'a',
            'payment_method' => 'cod',
        ]);

        $res->assertSessionHasErrors([
            'customer_name',
            'customer_phone',
            'customer_email',
            'address_detail',
        ]);
    }

    public function test_checkout_accepts_and_normalizes_valid_vietnam_phone_and_email(): void
    {
        $user = User::factory()->create();
        $this->createCartForUser($user);

        $res = $this->actingAs($user)->post('/checkout', [
            'customer_name' => '  Nguyễn   Văn Khách ',
            'customer_phone' => '0912 345 678',
            'customer_email' => 'KhachHang@Gmail.COM',
            'province' => 'Thành phố Hồ Chí Minh',
            'ward' => 'Phường Tây Thạnh',
            'address_detail' => '140 Lê Trọng Tấn',
            'payment_method' => 'cod',
        ]);

        $res->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'customer_name' => 'Nguyễn Văn Khách',
            'customer_phone' => '0912345678',
            'customer_email' => 'khachhang@gmail.com',
            'address_detail' => '140 Lê Trọng Tấn',
        ]);
    }
}
