<?php

namespace App\Console\Commands;

use App\Actions\Orders\CancelOrder;
use App\Enums\OrderStatus;
use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:cancel-expired')]
#[Description('Cancel orders that were not paid in time')]
class CancelExpiredOrders extends Command
{
    public function handle(CancelOrder $cancelOrder): void
    {
        Order::query()
            ->where('status', OrderStatus::Pending)
            ->where('expires_at', '<=', now())
            ->lazyById()
            ->each(function (Order $order) use ($cancelOrder): void {
                try {
                    if ($cancelOrder->handle($order)) {
                        $this->info("Cancelled $order->number");
                    }
                } catch (PaymentUnavailableException) {
                    // Reported already. The next run tries this order again.
                }
            });
    }
}
