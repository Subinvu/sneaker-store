<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Sneaker;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Sneaker>
 */
class SneakerFactory extends Factory
{
    protected $model = Sneaker::class;

    public function definition(): array
    {
        $name = 'Sneaker ' . ucfirst(fake()->unique()->words(3, true));
        $price = fake()->randomElement([1890000, 2490000, 2990000, 3490000, 4290000]);

        return [
            'brand_id' => Brand::factory(),
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(100, 999),
            'style_code' => strtoupper(fake()->bothify('??####-###')),
            'silhouette' => fake()->randomElement(['Air Force 1', 'Dunk Low', 'Samba', 'Ultraboost', '550']),
            'gender' => fake()->randomElement(['men', 'women', 'unisex', 'kids']),
            'fit_note' => fake()->randomElement(['true_to_size', 'runs_small', 'runs_large']),
            'upper_material' => fake()->randomElement(['Da thật', 'Vải lưới Mesh', 'Da lộn Suede', 'Vải Canvas']),
            'price' => $price,
            'sale_price' => fake()->boolean(40) ? $price - 300000 : null,
            'release_date' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'description' => fake()->paragraph(3),
            'status' => 'active',
            'is_featured' => fake()->boolean(30),
        ];
    }
}
