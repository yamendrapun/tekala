<?php

namespace App\Actions\Orders;

use App\Actions\Stock\ChangeStock;
use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Totals;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PlaceOrder
{
    // Without 0, O, 1, I and L, which look alike when somebody reads a number aloud
    private const string NUMBER_CHARACTERS = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function __construct(private readonly ChangeStock $changeStock) {}

    /**
     * @param  array<int, int>  $quantities  Quantity by product id
     * @param  int  $expectedTotal  What the customer saw in the cart
     *
     * @throws ConflictHttpException When a craft sold out or a price changed in the meantime
     */
    public function handle(User $user, Address $address, array $quantities, int $expectedTotal): Order
    {
        return DB::transaction(function () use ($user, $address, $quantities, $expectedTotal): Order {
            // Locked until the order is saved, so that two customers can't buy the last one.
            // Always in the same order, or two orders could wait for each other forever.
            $products = Product::published()
                ->whereKey(array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($products->count() < count($quantities)) {
                throw new ConflictHttpException(__('shop.unavailable'));
            }

            $subtotal = 0;

            foreach ($products as $product) {
                if ($product->stock < $quantities[$product->id]) {
                    throw new ConflictHttpException(__('shop.not_enough_stock', [
                        'name' => $product->translated('name'),
                        'stock' => $product->stock,
                    ]));
                }

                $subtotal += $product->price * $quantities[$product->id];
            }

            $totals = new Totals($subtotal);

            if ($totals->total !== $expectedTotal) {
                throw new ConflictHttpException(__('shop.total_changed'));
            }

            $order = Order::create([
                'number' => $this->newNumber(),
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'subtotal' => $totals->subtotal,
                'shipping_fee' => $totals->shippingFee,
                'total' => $totals->total,
                'tax' => $totals->tax,
                'ship_name' => $address->name,
                'ship_phone' => $address->phone,
                'ship_postal_code' => $address->postal_code,
                'ship_prefecture' => $address->prefecture,
                'ship_city' => $address->city,
                'ship_line1' => $address->line1,
                'ship_line2' => $address->line2,
                'expires_at' => now()->addMinutes(config()->integer('shop.payment_minutes')),
            ]);

            foreach ($products as $product) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'name_en' => $product->name_en,
                    'name_ja' => $product->name_ja,
                    'unit_price' => $product->price,
                    'quantity' => $quantities[$product->id],
                ]);

                $this->changeStock->handle($product, -$quantities[$product->id], StockReason::Order, $order);
            }

            return $order;
        }, attempts: 3);
    }

    /** Random, so that nobody can see how many orders the shop gets. */
    private function newNumber(): string
    {
        do {
            $number = 'TK-';

            for ($i = 0; $i < 8; $i++) {
                $number .= self::NUMBER_CHARACTERS[random_int(0, strlen(self::NUMBER_CHARACTERS) - 1)];
            }
        } while (Order::where('number', $number)->exists());

        return $number;
    }
}
