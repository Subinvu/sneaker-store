<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Size;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Thương hiệu (Brands)
        $brands = [
            ['name' => 'Nike', 'description' => 'Thương hiệu thể thao & sneaker hàng đầu thế giới với các dòng huyền thoại Air Force 1, Dunk, Pegasus, Kyrie.'],
            ['name' => 'Air Jordan', 'description' => 'Biểu tượng văn hóa bóng rổ và streetwear từ huyền thoại Michael Jordan.'],
            ['name' => 'Adidas', 'description' => 'Di sản thể thao Đức nổi bật với Samba, Gazelle, Campus 00s và công nghệ đệm Boost.'],
            ['name' => 'New Balance', 'description' => 'Phong cách retro-runner êm ái đặc trưng với 550, 530, 247 và dòng 990 Made in USA cao cấp.'],
            ['name' => 'Puma', 'description' => 'Thiết kế trẻ trung, năng động với các dòng Suede XL, Smash và Speedcat.'],
            ['name' => 'Vans', 'description' => 'Thương hiệu giày trượt ván kinh điển California nổi tiếng với Old Skool, Sk8-Hi và đế bánh quế Waffle.'],
            ['name' => 'Converse', 'description' => 'Biểu tượng giày vải Canvas vượt thời gian với dòng Chuck 70 cổ điển.'],
            ['name' => 'Ananas', 'description' => 'Thương hiệu sneaker Make-in-Vietnam nổi tiếng với dòng Basas, Urbas và Vintas.'],
        ];

        foreach ($brands as $b) {
            Brand::updateOrCreate(
                ['slug' => Str::slug($b['name'])],
                ['name' => $b['name'], 'description' => $b['description']]
            );
        }

        // 2. Danh mục (Categories)
        $categories = [
            ['name' => 'Lifestyle', 'description' => 'Giày thời trang dạo phố, đi học, phối đồ hằng ngày.'],
            ['name' => 'Running', 'description' => 'Giày chạy bộ đệm êm, thoáng khí, hỗ trợ hoàn trả năng lượng.'],
            ['name' => 'Basketball', 'description' => 'Giày bóng rổ cổ cao/cổ thấp bám sân và bảo vệ cổ chân.'],
            ['name' => 'Skate', 'description' => 'Giày trượt ván đế bằng lưu hóa chắc chắn, chống mài mòn.'],
            ['name' => 'Training', 'description' => 'Giày tập gym, thể hình ổn định đế và ôm chân.'],
        ];

        foreach ($categories as $c) {
            Category::updateOrCreate(
                ['slug' => Str::slug($c['name'])],
                ['name' => $c['name'], 'description' => $c['description']]
            );
        }

        // 3. Bảng màu chuẩn hóa (Colors)
        $colors = [
            ['name' => 'Trắng', 'hex_code' => '#FFFFFF'],
            ['name' => 'Đen', 'hex_code' => '#111827'],
            ['name' => 'Trắng / Đen (Panda)', 'hex_code' => '#374151'],
            ['name' => 'Đỏ / Trắng (Chicago)', 'hex_code' => '#DC2626'],
            ['name' => 'Xám', 'hex_code' => '#9CA3AF'],
            ['name' => 'Xanh Navy', 'hex_code' => '#1E3A8A'],
            ['name' => 'Kem / Be', 'hex_code' => '#E7DCCB'],
            ['name' => 'Xanh Lá', 'hex_code' => '#15803D'],
            ['name' => 'Xanh Dương', 'hex_code' => '#2563EB'],
            ['name' => 'Hồng Pastel', 'hex_code' => '#F472B6'],
        ];

        foreach ($colors as $col) {
            Color::updateOrCreate(
                ['slug' => Str::slug($col['name'])],
                ['name' => $col['name'], 'hex_code' => $col['hex_code']]
            );
        }

        // 4. Bảng quy đổi Size quốc tế (EU 36 -> 45)
        $sizes = [
            ['eu_size' => '36', 'us_size' => '4.5', 'uk_size' => '3.5', 'foot_length_cm' => 22.5, 'sort_order' => 1],
            ['eu_size' => '37', 'us_size' => '5.0', 'uk_size' => '4.0', 'foot_length_cm' => 23.0, 'sort_order' => 2],
            ['eu_size' => '38', 'us_size' => '6.0', 'uk_size' => '5.0', 'foot_length_cm' => 24.0, 'sort_order' => 3],
            ['eu_size' => '39', 'us_size' => '6.5', 'uk_size' => '5.5', 'foot_length_cm' => 24.5, 'sort_order' => 4],
            ['eu_size' => '40', 'us_size' => '7.0', 'uk_size' => '6.0', 'foot_length_cm' => 25.0, 'sort_order' => 5],
            ['eu_size' => '41', 'us_size' => '8.0', 'uk_size' => '7.0', 'foot_length_cm' => 26.0, 'sort_order' => 6],
            ['eu_size' => '42', 'us_size' => '8.5', 'uk_size' => '7.5', 'foot_length_cm' => 26.5, 'sort_order' => 7],
            ['eu_size' => '43', 'us_size' => '9.5', 'uk_size' => '8.5', 'foot_length_cm' => 27.5, 'sort_order' => 8],
            ['eu_size' => '44', 'us_size' => '10.0', 'uk_size' => '9.0', 'foot_length_cm' => 28.0, 'sort_order' => 9],
            ['eu_size' => '45', 'us_size' => '11.0', 'uk_size' => '10.0', 'foot_length_cm' => 29.0, 'sort_order' => 10],
        ];

        foreach ($sizes as $s) {
            Size::updateOrCreate(['eu_size' => $s['eu_size']], $s);
        }

        // 5. Mã giảm giá (Coupons)
        $coupons = [
            [
                'code' => 'SNEAKER10',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order_amount' => 1000000,
                'max_discount_amount' => 350000,
                'usage_limit' => 100,
                'used_count' => 2,
                'starts_at' => now()->subDays(10),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
            ],
            [
                'code' => 'GIAM200K',
                'discount_type' => 'fixed',
                'discount_value' => 200000,
                'min_order_amount' => 2500000,
                'max_discount_amount' => null,
                'usage_limit' => 50,
                'used_count' => 0,
                'starts_at' => now()->subDays(5),
                'expires_at' => now()->addMonths(2),
                'is_active' => true,
            ],
            [
                'code' => 'FREESHIP',
                'discount_type' => 'fixed',
                'discount_value' => 35000,
                'min_order_amount' => 500000,
                'max_discount_amount' => null,
                'usage_limit' => null,
                'used_count' => 0,
                'starts_at' => now()->subDays(1),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
        ];

        foreach ($coupons as $cp) {
            Coupon::updateOrCreate(['code' => $cp['code']], $cp);
        }

        // 6. Banner động trang chủ (Banners)
        $banners = [
            [
                'title' => 'BST Sneaker Chính Hãng 2026',
                'subtitle' => 'Air Force 1, Jordan 1, Adidas Samba & New Balance 550 — Ưu đãi lên đến 20%',
                'image_path' => 'banners/hero-collection.jpg',
                'link_url' => '/sneakers',
                'button_text' => 'Khám phá ngay',
                'position' => 'hero',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Air Jordan Icon Series',
                'subtitle' => 'Thiết kế bóng rổ kinh điển kết hợp phong cách đường phố hiện đại',
                'image_path' => 'banners/hero-jordan.jpg',
                'link_url' => '/sneakers?brand=air-jordan',
                'button_text' => 'Xem Air Jordan',
                'position' => 'hero',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'Miễn phí vận chuyển đơn từ 2.000.000₫ — Nhập mã SNEAKER10 giảm thêm 10%',
                'subtitle' => null,
                'image_path' => 'banners/promo-sale.jpg',
                'link_url' => '/sneakers?sale=1',
                'button_text' => 'Săn Sale',
                'position' => 'promo_bar',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Mid-Season Sneaker Sale — Giảm đến 20%',
                'subtitle' => 'Nhập mã SNEAKER10 giảm thêm 10% (tối đa 350.000₫) cho đơn từ 1.000.000₫',
                'image_path' => 'banners/promo-sale.jpg',
                'link_url' => '/sneakers?sale=1',
                'button_text' => 'Xem ưu đãi ngay',
                'position' => 'mid_section',
                'sort_order' => 1,
                'is_active' => true,
            ],
        ];

        foreach ($banners as $bn) {
            Banner::updateOrCreate(
                ['title' => $bn['title'], 'position' => $bn['position']],
                $bn
            );
        }
    }
}
