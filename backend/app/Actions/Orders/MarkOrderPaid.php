<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Mail\OrderPaid;
use App\Models\Order;
use App\Services\CheckoutSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MarkOrderPaid
{
    /**
     * Only call this with a session that comes from Stripe itself. Stripe may report the
     * same payment several times, so a second call changes nothing.
     */
    public function handle(CheckoutSession $session): void
    {
        if (! $session->isPaid) {
            return;
        }

        DB::transaction(function () use ($session): void {
            $order = Order::query()->with('user')->where('stripe_session_id', $session->id)->lockForUpdate()->first();

            if ($order?->status !== OrderStatus::Pending || $order->total !== $session->total) {
                // Paid or shipped already is normal. Everything else needs a person.
                if (! in_array($order?->status, [OrderStatus::Paid, OrderStatus::Shipped], true)) {
                    Log::critical('Stripe reports a payment that fits no open order.', ['session' => $session->id]);
                }

                return;
            }

            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
                'stripe_payment_intent_id' => $session->paymentIntentId,
            ]);

            if ($order->user !== null) {
                Mail::to($order->user)->queue(new OrderPaid($order));
            }
        });
    }
}
