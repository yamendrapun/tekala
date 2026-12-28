<?php

namespace App\Actions\Orders;

use App\Actions\Stock\ChangeStock;
use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    public function __construct(private readonly ChangeStock $changeStock) {}

    /**
     * Cancel an unpaid order and put its crafts back on the shelf.
     *
     * @return bool False when the order is no longer waiting for payment
     */
    public function handle(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            // Read again and locked. The customer and the clock may cancel at the same
            // moment, and the stock must only go back once.
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Pending) {
                return false;
            }

            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

            foreach ($order->items()->with('product')->reorder('product_id')->get() as $item) {
                // The product may have been deleted since
                if ($item->product !== null) {
                    $this->changeStock->handle($item->product, $item->quantity, StockReason::Cancelled, $order);
                }
            }

            return true;
        }, attempts: 3);
    }
}
