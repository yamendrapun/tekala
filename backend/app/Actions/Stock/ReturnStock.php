<?php

namespace App\Actions\Stock;

use App\Enums\StockReason;
use App\Models\Order;

class ReturnStock
{
    public function __construct(private readonly ChangeStock $changeStock) {}

    /** Put the crafts of a cancelled order back on the shelf. The order must be locked. */
    public function handle(Order $order): void
    {
        foreach ($order->items()->with('product')->reorder('product_id')->get() as $item) {
            // The product may have been deleted since
            if ($item->product !== null) {
                $this->changeStock->handle($item->product, $item->quantity, StockReason::Cancelled, $order);
            }
        }
    }
}
