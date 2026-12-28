<?php

namespace App\Actions\Orders;

use App\Actions\Stock\ReturnStock;
use App\Enums\OrderStatus;
use App\Mail\OrderRefunded;
use App\Models\Order;
use App\Services\StripeCheckout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RefundOrder
{
    public function __construct(
        private readonly StripeCheckout $stripe,
        private readonly ReturnStock $returnStock,
    ) {}

    /**
     * Cancel a paid order that has not been shipped, and give all the money back.
     *
     * @return bool False when the order is not paid, or already shipped
     */
    public function handle(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            // Stays locked while Stripe answers, so that nobody ships the order meanwhile
            $order = Order::query()->with('user')->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Paid || $order->stripe_payment_intent_id === null) {
                return false;
            }

            // If saving fails after this, the admin can try again. Stripe pays back only once.
            $this->stripe->refund($order->stripe_payment_intent_id, $order->number);

            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'refunded_at' => now(),
            ]);

            $this->returnStock->handle($order);

            if ($order->user !== null) {
                Mail::to($order->user)->queue(new OrderRefunded($order));
            }

            return true;
        });
    }
}
