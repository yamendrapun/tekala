<?php

namespace App\Actions\Orders;

use App\Models\Product;
use App\Support\Totals;

class PriceCart
{
    /**
     * A cart can be old. A craft that is gone or sold out is reported and not an error,
     * because the customer has to see what to change.
     *
     * @param  array<int, int>  $quantities  Quantity by product id
     * @return array{lines: list<array{product_id: int, product: Product|null, quantity: int, problem: string|null}>, totals: Totals}
     */
    public function handle(array $quantities): array
    {
        $products = Product::published()
            ->with(['category', 'images'])
            ->findMany(array_keys($quantities))
            ->keyBy('id');

        $lines = [];
        $subtotal = 0;

        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);
            $subtotal += ($product->price ?? 0) * $quantity;

            $lines[] = [
                'product_id' => $productId,
                'product' => $product,
                'quantity' => $quantity,
                'problem' => match (true) {
                    $product === null => 'unavailable',
                    $product->stock === 0 => 'sold_out',
                    $product->stock < $quantity => 'not_enough_stock',
                    default => null,
                },
            ];
        }

        return ['lines' => $lines, 'totals' => new Totals($subtotal)];
    }
}
