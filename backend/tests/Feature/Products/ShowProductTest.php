<?php

namespace Tests\Feature\Products;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_craft_is_shown_with_its_description_and_pictures(): void
    {
        $product = Product::factory()->create([
            'slug' => 'scarf', 'description_en' => 'Woven by hand.', 'description_ja' => '手織りです。',
        ]);
        $product->images()->create(['path' => 'products/scarf.jpg', 'alt_en' => 'A scarf', 'alt_ja' => 'スカーフ']);

        $this->getJson('/api/v1/products/scarf')
            ->assertOk()
            ->assertJsonPath('data.description', 'Woven by hand.')
            ->assertJsonPath('data.images', [[
                'url' => config('app.url').'/storage/products/scarf.jpg',
                'small_url' => config('app.url').'/storage/products/scarf-small.jpg',
                'alt' => 'A scarf',
            ]]);

        $this->getJson('/api/v1/products/scarf', ['Accept-Language' => 'ja'])
            ->assertJsonPath('data.description', '手織りです。')
            ->assertJsonPath('data.images.0.alt', 'スカーフ');
    }

    public function test_a_hidden_or_unknown_craft_is_not_found(): void
    {
        Product::factory()->hidden()->create(['slug' => 'secret']);

        $this->getJson('/api/v1/products/secret')->assertNotFound()->assertExactJson(['message' => 'We could not find this.']);
        $this->getJson('/api/v1/products/nothing')->assertNotFound();
    }

    public function test_a_sold_out_craft_can_still_be_seen(): void
    {
        Product::factory()->soldOut()->create(['slug' => 'scarf']);

        $this->getJson('/api/v1/products/scarf')->assertOk()->assertJsonPath('data.stock', 0);
    }

    public function test_categories_are_in_the_order_of_the_menu(): void
    {
        $second = Category::factory()->create(['slug' => 'paper', 'position' => 2]);
        Category::factory()->create(['slug' => 'home', 'name_ja' => '暮らし', 'position' => 1]);
        Product::factory()->for($second)->count(2)->create();
        Product::factory()->for($second)->hidden()->create();

        $this->getJson('/api/v1/categories', ['Accept-Language' => 'ja'])->assertOk()->assertExactJson(['data' => [
            ['slug' => 'home', 'name' => '暮らし', 'products_count' => 0],
            ['slug' => 'paper', 'name' => '紙', 'products_count' => 2],
        ]]);
    }

    public function test_the_demo_crafts_can_be_added_twice(): void
    {
        $this->seed(ProductSeeder::class);
        $this->seed(ProductSeeder::class);

        $this->getJson('/api/v1/products')
            ->assertJsonPath('meta.total', 24)
            ->assertJsonPath('data.0.slug', 'dhaka-scarf');
    }
}
