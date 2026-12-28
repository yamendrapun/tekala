<?php

namespace Database\Factories;

use App\Enums\Origin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'slug' => fake()->unique()->slug(3),
            'name_en' => 'Test craft',
            'name_ja' => 'テスト品',
            'description_en' => 'Made for a test.',
            'description_ja' => 'テスト用です。',
            'origin' => Origin::Nepal,
            'price' => 1000,
            'stock' => 5,
            'is_published' => true,
        ];
    }

    public function soldOut(): static
    {
        return $this->state(['stock' => 0]);
    }

    public function hidden(): static
    {
        return $this->state(['is_published' => false]);
    }
}
