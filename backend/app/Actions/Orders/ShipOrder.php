<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Mail\OrderShipped;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ShipOrder
{
    /** @return bool False when the order is not paid, or not waiting any more */
    public function handle(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::query()->with('user')->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Paid) {
                return false;
            }

            $order->update(['status' => OrderStatus::Shipped, 'shipped_at' => now()]);

            if ($order->user !== null) {
                Mail::to($order->user)->queue(new OrderShipped($order));
            }

            return true;
        });
    }
}
