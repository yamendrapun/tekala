<?php

namespace App\Actions\Orders;

use App\Actions\Stock\ChangeStock;
use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Models\Order;
use App\Services\StripeCheckout;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    public function __construct(
        private readonly ChangeStock $changeStock,
        private readonly StripeCheckout $stripe,
        private readonly MarkOrderPaid $markOrderPaid,
    ) {}

    /**
     * Cancel an unpaid order and put its crafts back on the shelf.
     *
     * @return bool False when the order is no longer waiting for payment
     */
    public function handle(Order $order): bool
    {
        if ($order->status !== OrderStatus::Pending || ! $this->closePaymentPage($order)) {
            return false;
        }

        $closedSessionId = $order->stripe_session_id;

        return DB::transaction(function () use ($order, $closedSessionId): bool {
            // Read again and locked. The customer and the clock may cancel at the same
            // moment, and the stock must only go back once.
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            // A payment page that was opened just now is still open, so try again later
            if ($order->status !== OrderStatus::Pending || $order->stripe_session_id !== $closedSessionId) {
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

    /**
     * First of all, so that nobody pays for an order that is about to be cancelled.
     *
     * @return bool False when the customer was faster and has paid
     */
    private function closePaymentPage(Order $order): bool
    {
        if ($order->stripe_session_id === null) {
            return true;
        }

        $session = $this->stripe->close($order->stripe_session_id);
        $this->markOrderPaid->handle($session);

        return $session->isExpired;
    }
}
