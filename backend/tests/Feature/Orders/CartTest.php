<?php

namespace Tests\Feature\Orders;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_cart_shows_prices_shipping_and_tax(): void
    {
        $scarf = Product::factory()->create(['name_en' => 'Dhaka scarf', 'price' => 4800]);
        $bowl = Product::factory()->create(['price' => 1600]);

        $this->quote([[$scarf->id, 1], [$bowl->id, 2]])->assertOk()->assertJson(['data' => [
            'items' => [
                ['product_id' => $scarf->id, 'quantity' => 1, 'total' => 4800, 'problem' => null, 'product' => ['name' => 'Dhaka scarf']],
                ['product_id' => $bowl->id, 'quantity' => 2, 'total' => 3200, 'problem' => null],
            ],
            'subtotal' => 8000,
            'shipping_fee' => 600,
            'total' => 8600,
            'tax' => 781,
            'free_shipping_from' => 10000,
            'can_order' => true,
        ]]);
    }

    #[DataProvider('shippingFees')]
    public function test_shipping_is_free_from_10000_yen(int $price, int $fee): void
    {
        $product = Product::factory()->create(['price' => $price]);

        $this->quote([[$product->id, 1]])
            ->assertJsonPath('data.shipping_fee', $fee)
            ->assertJsonPath('data.total', $price + $fee);
    }

    /** @return array<string, array{int, int}> */
    public static function shippingFees(): array
    {
        return ['just below' => [9999, 600], 'exactly' => [10000, 0], 'above' => [12800, 0]];
    }

    public function test_the_cart_says_what_can_not_be_ordered(): void
    {
        $few = Product::factory()->create(['price' => 1000, 'stock' => 2]);
        $soldOut = Product::factory()->soldOut()->create(['price' => 1000]);
        $hidden = Product::factory()->hidden()->create(['price' => 1000]);

        $response = $this->quote([[$few->id, 3], [$soldOut->id, 1], [$hidden->id, 1], [999999, 1]])->assertOk();

        $this->assertSame(['not_enough_stock', 'sold_out', 'unavailable', 'unavailable'], $response->json('data.items.*.problem'));
        $response->assertJsonPath('data.items.2.product', null)
            ->assertJsonPath('data.subtotal', 4000)
            ->assertJsonPath('data.can_order', false);
    }

    /** @param  array<string, mixed>  $cart */
    #[DataProvider('wrongCarts')]
    public function test_a_wrong_cart_is_explained(array $cart, string $field): void
    {
        $this->postJson('/api/v1/cart/quote', $cart)->assertUnprocessable()->assertJsonValidationErrors($field);

        $message = $this->postJson('/api/v1/cart/quote', $cart, ['Accept-Language' => 'ja'])->json('message');
        $this->assertDoesNotMatchRegularExpression('/[a-z]{2,}/', $message);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function wrongCarts(): array
    {
        return [
            'no items' => [['items' => []], 'items'],
            'items that are a text' => [['items' => 'bowl'], 'items'],
            'an item that is a text' => [['items' => ['bowl']], 'items.0.product_id'],
            'quantity 0' => [['items' => [['product_id' => 1, 'quantity' => 0]]], 'items.0.quantity'],
            'a negative quantity' => [['items' => [['product_id' => 1, 'quantity' => -5]]], 'items.0.quantity'],
            'too many' => [['items' => [['product_id' => 1, 'quantity' => 100]]], 'items.0.quantity'],
            'the same craft twice' => [['items' => [['product_id' => 1, 'quantity' => 1], ['product_id' => 1, 'quantity' => 1]]], 'items.0.product_id'],
        ];
    }

    /**
     * @param  list<array{int, int}>  $items
     * @return TestResponse<Response>
     */
    private function quote(array $items): TestResponse
    {
        return $this->postJson('/api/v1/cart/quote', [
            'items' => array_map(fn (array $item): array => ['product_id' => $item[0], 'quantity' => $item[1]], $items),
        ]);
    }
}
