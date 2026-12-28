<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductIdea;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ProductIdeaSeeder extends Seeder
{
    /**
     * Can run again at any time. Ideas that exist already stay as they are.
     */
    public function run(): void
    {
        $productIds = Product::pluck('id', 'slug');

        foreach (require database_path('data/product_ideas.php') as $idea) {
            ProductIdea::firstOrCreate(['name_en' => $idea['name_en']], [
                ...Arr::except($idea, 'product'),
                'product_id' => $idea['product'] === null ? null : $productIds[$idea['product']],
            ]);
        }
    }
}
