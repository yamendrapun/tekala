<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ProductSeeder extends Seeder
{
    /**
     * Can run again at any time. Crafts that exist already are updated.
     */
    public function run(): void
    {
        $data = require database_path('data/products.php');

        foreach ($data['categories'] as $position => $category) {
            Category::updateOrCreate(['slug' => $category['slug']], [...$category, 'position' => $position]);
        }

        $categoryIds = Category::pluck('id', 'slug');

        foreach ($data['products'] as $daysAgo => $craft) {
            $product = Product::firstOrNew(['slug' => $craft['slug']]);

            $product->forceFill([
                ...Arr::except($craft, 'category'),
                'category_id' => $categoryIds[$craft['category']],
                'is_published' => true,
                // On different days, so that "newest first" has an order
                'created_at' => $product->created_at ?? now()->subDays($daysAgo),
            ])->save();
        }
    }
}
