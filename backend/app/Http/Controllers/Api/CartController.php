<?php

namespace App\Http\Controllers\Api;

use App\Actions\Orders\PriceCart;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\CartRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    /**
     * Prices a cart without saving anything.
     */
    public function quote(CartRequest $request, PriceCart $priceCart): JsonResponse
    {
        ['lines' => $lines, 'totals' => $totals] = $priceCart->handle($request->quantities());

        return response()->json(['data' => [
            'items' => array_map(fn (array $line): array => [
                'product_id' => $line['product_id'],
                'quantity' => $line['quantity'],
                'total' => ($line['product']->price ?? 0) * $line['quantity'],
                'problem' => $line['problem'],
                'product' => $line['product'] === null ? null : new ProductResource($line['product']),
            ], $lines),
            'subtotal' => $totals->subtotal,
            'shipping_fee' => $totals->shippingFee,
            'total' => $totals->total,
            'tax' => $totals->tax,
            'free_shipping_from' => config()->integer('shop.free_shipping_from'),
            'can_order' => array_filter(array_column($lines, 'problem')) === [],
        ]]);
    }
}
