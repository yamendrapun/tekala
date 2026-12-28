<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\StripeCheckout;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class StartPayment
{
    public function __construct(
        private readonly StripeCheckout $stripe,
        private readonly MarkOrderPaid $markOrderPaid,
    ) {}

    /**
     * @return string The address of Stripe's payment page
     *
     * @throws ConflictHttpException When the order can't be paid any more
     */
    public function handle(Order $order): string
    {
        if ($order->status !== OrderStatus::Pending || $order->expires_at->isPast()) {
            throw new ConflictHttpException(__('shop.cannot_pay'));
        }

        $session = $order->stripe_session_id === null
            ? $this->stripe->open($order)
            : $this->stripe->find($order->stripe_session_id);

        if ($session->isPaid) {
            // Stripe's message has not arrived yet
            $this->markOrderPaid->handle($session);
        }

        if (! $session->isOpen || $session->url === null) {
            throw new ConflictHttpException(__('shop.cannot_pay'));
        }

        if (! $this->remember($order, $session->id)) {
            $this->stripe->close($session->id);

            throw new ConflictHttpException(__('shop.cannot_pay'));
        }

        return $session->url;
    }

    /** False when the order was cancelled, or got another page, while Stripe was answering. */
    private function remember(Order $order, string $sessionId): bool
    {
        return DB::transaction(function () use ($order, $sessionId): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Pending || ! in_array($order->stripe_session_id, [null, $sessionId], true)) {
                return false;
            }

            $order->update(['stripe_session_id' => $sessionId]);

            return true;
        });
    }
}
