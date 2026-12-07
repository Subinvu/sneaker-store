<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerImage;
use App\Models\SneakerVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SneakerSeeder extends Seeder
{
    public function run(): void
    {
        $brands = Brand::pluck('id', 'slug');
        $categories = Category::pluck('id', 'slug');
        $colors = Color::pluck('id', 'slug');
        $sizes = Size::orderBy('sort_order')->get()->keyBy('eu_size');

        $catalog = [
            [
                'brand' => 'nike',
                'category' => 'lifestyle',
                'name' => "Nike Air Force 1 '07 Triple White",
                'style_code' => 'CW2288-111',
                'silhouette' => 'Air Force 1',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Da thật cao cấp',
                'price' => 2929000,
                'sale_price' => 2690000,
                'release_date' => '2025-09-01',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/cw2288-111.jpg',
                'description' => 'Biểu tượng bất hủ từ năm 1982 với thân da mịn sắc nét, bộ đệm Nike Air êm ái suốt ngày dài và khả năng phối hợp mọi phong cách trang phục.',
                'colors' => ['trang', 'den'],
                'sizes' => ['38', '39', '40', '41', '42', '43'],
            ],
            [
                'brand' => 'nike',
                'category' => 'skate',
                'name' => 'Nike Dunk Low Retro Panda',
                'style_code' => 'DD1391-100',
                'silhouette' => 'Dunk Low',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Da tổng hợp & Da thật',
                'price' => 3190000,
                'sale_price' => 2890000,
                'release_date' => '2025-10-15',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/dd1391-100.jpg',
                'description' => 'Phối màu trắng đen kinh điển dễ phối đồ nhất của dòng Nike Dunk Low, cổ giày lót mút mềm và đế cao su bám đường cực tốt.',
                'colors' => ['trang-den-panda'],
                'sizes' => ['37', '38', '39', '40', '41', '42', '43'],
            ],
            [
                'brand' => 'air-jordan',
                'category' => 'basketball',
                'name' => 'Air Jordan 1 Low Bred Toe',
                'style_code' => '553558-612',
                'silhouette' => 'Air Jordan 1',
                'gender' => 'men',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Da thật',
                'price' => 3650000,
                'sale_price' => 3290000,
                'release_date' => '2025-11-10',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/553558-612.jpg',
                'description' => 'Lấy cảm hứng từ phối màu huyền thoại Chicago Bulls, kết hợp đệm Air-Sole gót chân nhẹ êm và logo Wings thêu nổi tinh xảo.',
                'colors' => ['do-trang-chicago', 'den'],
                'sizes' => ['40', '41', '42', '43', '44'],
            ],
            [
                'brand' => 'air-jordan',
                'category' => 'basketball',
                'name' => 'Air Jordan 1 Retro High OG Chicago',
                'style_code' => 'DZ5485-612',
                'silhouette' => 'Air Jordan 1',
                'gender' => 'men',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Da hạt Vintage',
                'price' => 5890000,
                'sale_price' => null,
                'release_date' => '2026-01-20',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/dz5485-612.jpg',
                'description' => 'Phiên bản cổ cao sưu tầm với chất liệu da vintage đặc trưng, tôn vinh dấu ấn lịch sử năm 1985 của dòng Jordan.',
                'colors' => ['do-trang-chicago'],
                'sizes' => ['40', '41', '42', '43', '44'],
            ],
            [
                'brand' => 'nike',
                'category' => 'running',
                'name' => 'Nike Air Zoom Pegasus 41',
                'style_code' => 'FD2722-001',
                'silhouette' => 'Pegasus',
                'gender' => 'men',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Vải lưới Engineered Mesh',
                'price' => 3829000,
                'sale_price' => 3450000,
                'release_date' => '2026-03-05',
                'is_featured' => false,
                'thumbnail_path' => 'sneakers/fd2722-001.jpg',
                'description' => 'Đệm ReactX hoàn trả năng lượng cao hơn 13% kết hợp hai túi khí Air Zoom giúp chạy bộ đường dài cực êm và bền bỉ.',
                'colors' => ['den', 'xanh-duong'],
                'sizes' => ['40', '41', '42', '43', '44', '45'],
            ],
            [
                'brand' => 'adidas',
                'category' => 'lifestyle',
                'name' => 'Adidas Samba OG Cloud White',
                'style_code' => 'B75806',
                'silhouette' => 'Samba',
                'gender' => 'unisex',
                'fit_note' => 'runs_small',
                'upper_material' => 'Da mịn & Mũi da lộn Suede',
                'price' => 2700000,
                'sale_price' => 2490000,
                'release_date' => '2025-12-01',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/b75806.jpg',
                'description' => 'Mẫu giày biểu tượng sân cỏ trong nhà thập niên 50 trở thành cơn sốt thời trang đường phố toàn cầu với đế cao su gum đặc trưng. Lưu ý: form ôm ngang, chân bè nên tăng 0.5 size.',
                'colors' => ['trang', 'den'],
                'sizes' => ['36', '37', '38', '39', '40', '41', '42', '43'],
            ],
            [
                'brand' => 'adidas',
                'category' => 'running',
                'name' => 'Adidas Ultraboost Light',
                'style_code' => 'HQ6339',
                'silhouette' => 'Ultraboost',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Vải dệt Primeknit+',
                'price' => 4500000,
                'sale_price' => 3890000,
                'release_date' => '2026-02-14',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/hq6339.jpg',
                'description' => 'Thế hệ đệm Light BOOST nhẹ hơn 30% kết hợp đế cao su Continental chống trượt vượt trội trong mọi điều kiện thời tiết.',
                'colors' => ['trang', 'xam'],
                'sizes' => ['38', '39', '40', '41', '42', '43', '44'],
            ],
            [
                'brand' => 'adidas',
                'category' => 'lifestyle',
                'name' => 'Adidas Gazelle Indoor Collegiate Green',
                'style_code' => 'HQ8717',
                'silhouette' => 'Gazelle',
                'gender' => 'women',
                'fit_note' => 'runs_small',
                'upper_material' => 'Da lộn Suede',
                'price' => 2900000,
                'sale_price' => null,
                'release_date' => '2026-04-10',
                'is_featured' => false,
                'thumbnail_path' => 'sneakers/hq8717.jpg',
                'description' => 'Thân giày da lộn mềm mại sắc xanh lá nổi bật trên đế gum trong suốt cổ điển, cực dễ tạo điểm nhấn cho outfit tối giản.',
                'colors' => ['xanh-la', 'hong-pastel'],
                'sizes' => ['36', '37', '38', '39', '40'],
            ],
            [
                'brand' => 'new-balance',
                'category' => 'basketball',
                'name' => 'New Balance 550 White Grey',
                'style_code' => 'BB550PB1',
                'silhouette' => '550',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Da thật & Lưới thoáng khí',
                'price' => 3195000,
                'sale_price' => 2790000,
                'release_date' => '2025-11-20',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/bb550pb1.jpg',
                'description' => 'Tái sinh từ thiết kế bóng rổ cổ điển năm 1989, New Balance 550 mang dáng vẻ retro thanh lịch với gam trắng xám tinh tế.',
                'colors' => ['trang', 'xam'],
                'sizes' => ['37', '38', '39', '40', '41', '42', '43'],
            ],
            [
                'brand' => 'new-balance',
                'category' => 'running',
                'name' => 'New Balance 530 White Silver Navy',
                'style_code' => 'MR530SG',
                'silhouette' => '530',
                'gender' => 'unisex',
                'fit_note' => 'runs_large',
                'upper_material' => 'Vải lưới Mesh thoáng khí',
                'price' => 2790000,
                'sale_price' => 2550000,
                'release_date' => '2026-01-12',
                'is_featured' => true,
                'thumbnail_path' => 'sneakers/mr530sg.jpg',
                'description' => 'Phong cách dad-shoe thập niên 2000 siêu nhẹ, cực thoáng mát với công nghệ đệm ABZORB giảm chấn êm ái cho người hay di chuyển.',
                'colors' => ['xanh-navy', 'xam'],
                'sizes' => ['36', '37', '38', '39', '40', '41', '42'],
            ],
            [
                'brand' => 'puma',
                'category' => 'skate',
                'name' => 'Puma Suede XL Black White',
                'style_code' => '395205-02',
                'silhouette' => 'Suede XL',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Da lộn Suede',
                'price' => 2499000,
                'sale_price' => 2190000,
                'release_date' => '2026-05-01',
                'is_featured' => false,
                'thumbnail_path' => 'sneakers/395205-02.jpg',
                'description' => 'Phiên bản lưỡi gà phồng và dây bản lớn đậm chất Y2K & văn hóa trượt ván đường phố, mang lại vẻ ngoài cá tính mạnh mẽ.',
                'colors' => ['den', 'xanh-navy'],
                'sizes' => ['38', '39', '40', '41', '42', '43'],
            ],
            [
                'brand' => 'ananas',
                'category' => 'training',
                'name' => 'Ananas Urbas Corluray Pack Low Top',
                'style_code' => 'AV00201',
                'silhouette' => 'Urbas',
                'gender' => 'unisex',
                'fit_note' => 'true_to_size',
                'upper_material' => 'Vải nhung tăm Corduroy & Suede',
                'price' => 650000,
                'sale_price' => 590000,
                'release_date' => '2026-06-15',
                'is_featured' => false,
                'thumbnail_path' => 'sneakers/av00201.jpg',
                'description' => 'Sneaker Việt Nam thiết kế đế lưu hóa bền chắc, chất liệu nhung tăm kết hợp da lộn trẻ trung phù hợp sinh viên đi học và dạo phố.',
                'colors' => ['kem-be', 'xanh-la'],
                'sizes' => ['36', '37', '38', '39', '40', '41', '42'],
            ],
        ];

        $galleryPool = [
            'sneakers/gallery/detail-1.jpg',
            'sneakers/gallery/detail-2.jpg',
            'sneakers/gallery/detail-3.jpg',
        ];

        foreach ($catalog as $idx => $item) {
            $sneaker = Sneaker::updateOrCreate(
                ['style_code' => $item['style_code']],
                [
                    'brand_id' => $brands[$item['brand']] ?? null,
                    'category_id' => $categories[$item['category']] ?? null,
                    'name' => $item['name'],
                    'slug' => Str::slug($item['name']),
                    'silhouette' => $item['silhouette'],
                    'gender' => $item['gender'],
                    'fit_note' => $item['fit_note'],
                    'upper_material' => $item['upper_material'],
                    'price' => $item['price'],
                    'sale_price' => $item['sale_price'],
                    'release_date' => $item['release_date'],
                    'description' => $item['description'],
                    'thumbnail_path' => $item['thumbnail_path'],
                    'status' => 'active',
                    'is_featured' => $item['is_featured'],
                ]
            );

            // Tạo ma trận biến thể Màu × Size × SKU × Stock
            foreach ($item['colors'] as $cIndex => $colorSlug) {
                $colorId = $colors[$colorSlug] ?? null;
                if (! $colorId) {
                    continue;
                }

                $colorCode = strtoupper(substr(str_replace('-', '', $colorSlug), 0, 3));

                foreach ($item['sizes'] as $sIndex => $eu) {
                    $sizeModel = $sizes[$eu] ?? null;
                    if (! $sizeModel) {
                        continue;
                    }

                    // Cố ý để vài size hết hàng (0) hoặc sắp hết (2) để minh họa UI thực tế
                    $stock = (($idx + $sIndex) % 7 === 0) ? 0 : ((($idx + $cIndex + $sIndex) % 5 === 0) ? 2 : (6 + (($idx * 3 + $sIndex) % 12)));

                    SneakerVariant::updateOrCreate(
                        [
                            'sneaker_id' => $sneaker->id,
                            'color_id' => $colorId,
                            'size_id' => $sizeModel->id,
                        ],
                        [
                            'sku' => "{$item['style_code']}-{$colorCode}-{$eu}",
                            'price_override' => null,
                            'stock' => $stock,
                            'is_active' => true,
                        ]
                    );
                }

                // Tạo ảnh gallery mẫu gắn theo màu
                if ($sneaker->images()->where('color_id', $colorId)->count() === 0) {
                    SneakerImage::create([
                        'sneaker_id' => $sneaker->id,
                        'color_id' => $colorId,
                        'image_path' => $cIndex === 0 ? $item['thumbnail_path'] : $galleryPool[($idx + $cIndex) % count($galleryPool)],
                        'caption' => 'Góc nghiêng sản phẩm',
                        'sort_order' => $cIndex * 2 + 1,
                    ]);
                    SneakerImage::create([
                        'sneaker_id' => $sneaker->id,
                        'color_id' => $colorId,
                        'image_path' => $galleryPool[($idx + $cIndex + 1) % count($galleryPool)],
                        'caption' => 'Chi tiết thân & đế giày',
                        'sort_order' => $cIndex * 2 + 2,
                    ]);
                }
            }
        }
    }
}
