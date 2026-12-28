<?php

namespace Tests\Feature\Admin;

use App\Actions\Stock\ChangeStock;
use App\Enums\StockReason;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Asha']);
        $this->actingAs($this->admin);
    }

    public function test_the_admin_adds_a_craft(): void
    {
        $id = $this->postJson('/api/v1/admin/products', $this->craft())
            ->assertCreated()
            // Hidden and without stock until the admin is ready
            ->assertJson(['data' => ['slug' => 'singing-bowl', 'name_ja' => 'シンギングボウル', 'stock' => 0, 'is_published' => false]])
            ->json('data.id');

        $this->getJson('/api/v1/products/singing-bowl')->assertNotFound();
        $this->getJson("/api/v1/admin/products/$id")->assertOk();

        $this->patchJson("/api/v1/admin/products/$id", ['is_published' => true, 'price' => 5200, 'slug' => 'singing-bowl'])
            ->assertOk()
            ->assertJsonPath('data.price', 5200)
            ->assertJsonPath('data.name_en', 'Singing bowl');
        $this->getJson('/api/v1/products/singing-bowl')->assertOk();
    }

    public function test_wrong_values_are_refused(): void
    {
        $product = Product::factory()->create(['slug' => 'taken']);

        $this->postJson('/api/v1/admin/products', [])->assertJsonValidationErrors([
            'category_id', 'slug', 'name_en', 'name_ja', 'description_en', 'description_ja', 'origin', 'price',
        ]);
        $this->postJson('/api/v1/admin/products', [
            ...$this->craft(), 'slug' => 'taken', 'category_id' => 0, 'origin' => 'mars', 'price' => 0,
        ])->assertJsonValidationErrors(['slug', 'category_id', 'origin', 'price']);

        foreach (['Big Letters', 'two--hyphens', '-start', '../admin'] as $slug) {
            $this->patchJson("/api/v1/admin/products/$product->id", ['slug' => $slug, 'name_en' => null])
                ->assertJsonValidationErrors(['slug', 'name_en']);
        }
    }

    public function test_the_stock_can_not_be_changed_without_a_reason(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->patchJson("/api/v1/admin/products/$product->id", ['stock' => 99])->assertOk()->assertJsonPath('data.stock', 5);
        $this->postJson('/api/v1/admin/products', [...$this->craft(), 'stock' => 99])->assertCreated()->assertJsonPath('data.stock', 0);
    }

    public function test_the_list_also_has_hidden_crafts(): void
    {
        $hidden = Product::factory()->hidden()->create(['stock' => 9]);
        $shown = Product::factory()->create(['stock' => 1]);

        $this->getJson('/api/v1/admin/products?sort=stock')->assertOk()
            ->assertJsonPath('data.*.id', [$shown->id, $hidden->id])
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/admin/products?is_published=0')->assertJsonPath('data.*.id', [$hidden->id]);
        $this->getJson('/api/v1/admin/products?is_published=1')->assertJsonPath('data.*.id', [$shown->id]);

        // The shop knows neither of these filters
        $this->getJson('/api/v1/products?is_published=0')->assertJsonPath('data.*.id', [$shown->id]);
        $this->getJson('/api/v1/products?sort=stock')->assertUnprocessable();
    }

    public function test_only_a_craft_that_nobody_ordered_can_be_deleted(): void
    {
        $ordered = Product::factory()->create();
        Order::factory()->create()->items()->create([
            'product_id' => $ordered->id, 'name_en' => 'A', 'name_ja' => 'A', 'unit_price' => 1000, 'quantity' => 1,
        ]);
        $mistake = Product::factory()->create();

        $this->deleteJson("/api/v1/admin/products/$ordered->id")->assertConflict()
            ->assertJsonPath('message', 'This craft has been ordered and can no longer be deleted. Please hide it instead.');
        $this->deleteJson("/api/v1/admin/products/$mistake->id")->assertNoContent();

        $this->assertModelExists($ordered);
        $this->assertModelMissing($mistake);
        $this->deleteJson("/api/v1/admin/products/$mistake->id")->assertNotFound();
    }

    public function test_the_stock_history_explains_every_change(): void
    {
        $product = Product::factory()->create(['stock' => 0]);
        $address = "/api/v1/admin/products/$product->id/stock";

        $this->postJson($address, ['change' => 10, 'reason' => 'restock'])->assertOk()->assertJsonPath('data.stock', 10);
        $this->postJson($address, ['change' => -3, 'reason' => 'correction'])->assertOk()->assertJsonPath('data.stock', 7);
        $order = Order::factory()->create();
        app(ChangeStock::class)->handle($product->refresh(), -2, StockReason::Order, $order);

        $this->getJson($address)->assertOk()->assertJson(['data' => [
            ['change' => -2, 'reason' => 'order', 'order_number' => $order->number, 'changed_by' => null],
            ['change' => -3, 'reason' => 'correction', 'order_number' => null, 'changed_by' => 'Asha'],
            ['change' => 10, 'reason' => 'restock', 'changed_by' => 'Asha'],
        ], 'meta' => ['total' => 3]]);
    }

    public function test_a_wrong_stock_change_is_refused(): void
    {
        $product = Product::factory()->create(['stock' => 2]);
        $address = "/api/v1/admin/products/$product->id/stock";

        $this->postJson($address, ['change' => -3, 'reason' => 'correction'])->assertConflict()
            ->assertJsonPath('message', 'The stock can not go below 0. There are 2 now.');

        foreach ([[0, 'correction'], [-1, 'restock'], ['many', 'restock'], [20000, 'restock']] as [$change, $reason]) {
            $this->postJson($address, ['change' => $change, 'reason' => $reason])->assertJsonValidationErrors(['change']);
        }

        // An order is the only thing that may use this reason
        $this->postJson($address, ['change' => 1, 'reason' => 'order'])->assertJsonValidationErrors(['reason']);
        $this->postJson($address, ['change' => 1, 'reason' => ['restock']])->assertJsonValidationErrors(['reason']);

        $this->assertSame(2, $product->refresh()->stock);
        $this->postJson('/api/v1/admin/products/999999/stock', ['change' => 1, 'reason' => 'restock'])->assertNotFound();
    }

    public function test_categories(): void
    {
        $id = $this->postJson('/api/v1/admin/categories', ['slug' => 'metal', 'name_en' => 'Metal', 'name_ja' => '金属'])
            ->assertCreated()
            ->assertJsonPath('data.position', 0)
            ->json('data.id');

        $this->patchJson("/api/v1/admin/categories/$id", ['name_en' => 'Metalwork', 'slug' => 'metal'])
            ->assertOk()->assertJsonPath('data.name_en', 'Metalwork');
        $this->postJson('/api/v1/admin/categories', ['slug' => 'metal'])->assertJsonValidationErrors(['slug', 'name_en', 'name_ja']);

        $product = Product::factory()->hidden()->create(['category_id' => $id]);
        $this->getJson('/api/v1/admin/categories')->assertJsonPath('data.0.products_count', 1);
        $this->deleteJson("/api/v1/admin/categories/$id")->assertConflict();

        $product->delete();
        $this->deleteJson("/api/v1/admin/categories/$id")->assertNoContent();
        $this->assertSame(0, Category::count());
    }

    /** @return array<string, mixed> */
    private function craft(): array
    {
        return [
            'category_id' => Category::factory()->create()->id,
            'slug' => 'singing-bowl',
            'name_en' => 'Singing bowl',
            'name_ja' => 'シンギングボウル',
            'description_en' => 'Hammered by hand.',
            'description_ja' => '手打ちです。',
            'origin' => 'nepal',
            'price' => 4800,
        ];
    }
}
