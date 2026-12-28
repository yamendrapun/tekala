<?php

namespace Tests\Feature\Products;

use App\Enums\Origin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_shows_what_a_product_card_needs(): void
    {
        $product = Product::factory()
            ->for(Category::factory()->create(['slug' => 'textiles', 'name_en' => 'Textiles']))
            ->create(['slug' => 'scarf', 'name_en' => 'Scarf', 'price' => 4800, 'stock' => 3]);
        $product->images()->create(['path' => 'products/second.jpg', 'alt_en' => 'Back', 'alt_ja' => '後ろ', 'position' => 2]);
        $product->images()->create(['path' => 'products/main.jpg', 'alt_en' => 'Front', 'alt_ja' => '前', 'position' => 1]);

        $this->getJson('/api/v1/products')->assertOk()->assertExactJsonStructure([
            'data' => [['id', 'slug', 'name', 'origin', 'price', 'stock', 'rating', 'reviews_count', 'category' => ['slug', 'name'], 'image' => ['url', 'small_url', 'alt']]],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ])->assertJson(['data' => [[
            'slug' => 'scarf',
            'name' => 'Scarf',
            'origin' => 'nepal',
            'price' => 4800,
            'stock' => 3,
            'category' => ['slug' => 'textiles', 'name' => 'Textiles'],
            'image' => ['alt' => 'Front'],
        ]]]);
    }

    public function test_the_list_is_in_the_language_of_the_customer(): void
    {
        Product::factory()->create(['name_ja' => 'スカーフ']);

        $this->getJson('/api/v1/products', ['Accept-Language' => 'ja'])
            ->assertJsonPath('data.0.name', 'スカーフ')
            ->assertJsonPath('data.0.category.name', '紙')
            ->assertJsonPath('data.0.image', null);
    }

    public function test_hidden_crafts_are_not_in_the_list(): void
    {
        Product::factory()->hidden()->create();

        $this->getJson('/api/v1/products')->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
    }

    public function test_the_list_has_pages(): void
    {
        Product::factory()->count(14)->create(['origin' => Origin::Japan]);

        $first = $this->getJson('/api/v1/products?origin=japan')
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta', ['current_page' => 1, 'last_page' => 2, 'per_page' => 12, 'total' => 14])
            ->assertJsonPath('links.prev', null);

        // The link keeps the filter
        $this->assertStringContainsString('origin=japan', $first->json('links.next'));
        $second = $this->getJson($first->json('links.next'))->assertJsonCount(2, 'data')->assertJsonPath('links.next', null);

        // Everything has the same date here, and still nothing is shown twice
        $ids = [...$first->json('data.*.id'), ...$second->json('data.*.id')];
        $this->assertCount(14, array_unique($ids));

        $this->getJson('/api/v1/products?page=3')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/products?per_page=5')->assertJsonCount(5, 'data');
    }

    /** @param  list<string>  $expected */
    #[DataProvider('filters')]
    public function test_the_list_can_be_filtered_and_sorted(string $query, array $expected): void
    {
        $paper = Category::factory()->create(['slug' => 'paper']);
        $textiles = Category::factory()->create(['slug' => 'textiles']);

        Product::factory()->for($paper)->create([
            'slug' => 'notebook', 'name_en' => 'Lokta notebook', 'name_ja' => 'ロクタ紙のノート', 'price' => 1400,
            'description_en' => '100% handmade', 'created_at' => '2026-12-03',
        ]);
        Product::factory()->for($textiles)->soldOut()->create([
            'slug' => 'scarf', 'name_en' => 'Dhaka scarf', 'price' => 4800,
            'description_en' => 'Handmade cotton', 'created_at' => '2026-12-02',
        ]);
        Product::factory()->for($textiles)->create([
            'slug' => 'cloth', 'name_en' => 'Tenugui cloth', 'name_ja' => '手ぬぐい', 'price' => 1200,
            'origin' => Origin::Japan, 'created_at' => '2026-12-01',
        ]);

        $response = $this->getJson("/api/v1/products?$query")->assertOk();

        $this->assertSame($expected, $response->json('data.*.slug'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function filters(): array
    {
        return [
            'newest first without a choice' => ['', ['notebook', 'scarf', 'cloth']],
            'oldest first' => ['sort=created_at', ['cloth', 'scarf', 'notebook']],
            'cheapest first' => ['sort=price', ['cloth', 'notebook', 'scarf']],
            'most expensive first' => ['sort=-price', ['scarf', 'notebook', 'cloth']],
            'category' => ['category=textiles', ['scarf', 'cloth']],
            'origin' => ['origin=japan', ['cloth']],
            'lowest price' => ['min_price=1400', ['notebook', 'scarf']],
            'highest price' => ['max_price=1400', ['notebook', 'cloth']],
            'highest price of 0' => ['max_price=0', []],
            'price range' => ['min_price=1300&max_price=2000', ['notebook']],
            'in stock' => ['in_stock=1', ['notebook', 'cloth']],
            'in stock or not' => ['in_stock=0', ['notebook', 'scarf', 'cloth']],
            'several filters' => ['category=textiles&in_stock=1', ['cloth']],
            'search in the name' => ['search=LOKTA', ['notebook']],
            'search in the description' => ['search=cotton', ['scarf']],
            'search for two words' => ['search=scarf+handmade', ['scarf']],
            'search in Japanese' => ['search='.urlencode('手ぬぐい'), ['cloth']],
            'search with a wide space' => ['search='.urlencode('ロクタ　ノート'), ['notebook']],
            'search for a percent sign' => ['search='.urlencode('100%'), ['notebook']],
            'search for an underscore' => ['search=_', []],
            'search for nothing' => ['search=', ['notebook', 'scarf', 'cloth']],
            'search that finds nothing' => ['search=teapot', []],
        ];
    }

    #[DataProvider('wrongRequests')]
    public function test_a_wrong_filter_is_explained(string $query, string $field): void
    {
        $this->getJson("/api/v1/products?$query")->assertUnprocessable()->assertOnlyJsonValidationErrors($field);

        // Without a translation, the message would be in English
        $message = $this->getJson("/api/v1/products?$query", ['Accept-Language' => 'ja'])->json('message');
        $this->assertDoesNotMatchRegularExpression('/[a-z]{2,}/', $message);
    }

    /** @return array<string, array{string, string}> */
    public static function wrongRequests(): array
    {
        return [
            'too many on a page' => ['per_page=51', 'per_page'],
            'page 0' => ['page=0', 'page'],
            'a page that is far too high' => ['page=9999999999999999', 'page'],
            'a page that is not a number' => ['page=two', 'page'],
            'an unknown category' => ['category=cars', 'category'],
            'an unknown country' => ['origin=france', 'origin'],
            'an unknown order' => ['sort=stock', 'sort'],
            'a price with a sign' => ['min_price=-1', 'min_price'],
            'a range the wrong way round' => ['min_price=2000&max_price=1000', 'max_price'],
            'stock that is not yes or no' => ['in_stock=maybe', 'in_stock'],
            'a search that is too long' => ['search='.str_repeat('a', 101), 'search'],
            'a list instead of a text' => ['search[]=a', 'search'],
        ];
    }

    public function test_more_crafts_do_not_need_more_queries(): void
    {
        Product::factory()->count(2)->create();
        $few = $this->countQueries();

        Product::factory()->count(10)->create();

        $this->assertSame($few, $this->countQueries());
    }

    private function countQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/v1/products')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
