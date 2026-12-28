<?php

namespace App\Services;

use App\Exceptions\PaymentUnavailableException;
use App\Models\Order;
use App\Models\OrderItem;
use Closure;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\Service\Checkout\SessionService;
use Stripe\StripeClient;

/**
 * The only class that talks to Stripe.
 */
class StripeCheckout
{
    /**
     * Open a payment page. Asking twice for the same order gives the same page.
     */
    public function open(Order $order): CheckoutSession
    {
        $locale = app()->getLocale();
        $page = config('app.url').'/orders/'.$order->number;

        $lines = $order->items
            ->map(fn (OrderItem $item): array => $this->line($item->translated('name'), $item->unit_price, $item->quantity))
            ->all();

        if ($order->shipping_fee > 0) {
            $lines[] = $this->line(__('shop.shipping'), $order->shipping_fee);
        }

        return $this->ask(fn (SessionService $sessions) => $sessions->create([
            'mode' => 'payment',
            'line_items' => $lines,
            // Cards only. Paying at a convenience store can take days, but the crafts
            // are kept for only 30 minutes.
            'allowed_payment_method_types' => ['card'],
            'adaptive_pricing' => ['enabled' => false],
            'customer_email' => $order->user?->email,
            'client_reference_id' => $order->number,
            'locale' => $locale,
            'success_url' => $page.'?payment=done',
            'cancel_url' => $page,
            // Stripe wants at least 30 minutes from now. CancelOrder closes the page earlier.
            'expires_at' => $order->expires_at->addMinutes(31)->getTimestamp(),
        ], [
            'idempotency_key' => "order-$order->number-$locale",
        ]));
    }

    public function find(string $sessionId): CheckoutSession
    {
        return $this->ask(fn (SessionService $sessions) => $sessions->retrieve($sessionId));
    }

    /**
     * Close a payment page, so that nobody can pay for a cancelled order.
     *
     * @return CheckoutSession Not expired when the customer was faster and has paid
     */
    public function close(string $sessionId): CheckoutSession
    {
        return $this->ask(function (SessionService $sessions) use ($sessionId) {
            try {
                return $sessions->expire($sessionId);
            } catch (InvalidRequestException) {
                // Only an open page can be closed. Find out what happened to this one.
                return $sessions->retrieve($sessionId);
            }
        });
    }

    /** @param  Closure(SessionService): Session  $question */
    private function ask(Closure $question): CheckoutSession
    {
        try {
            $secret = (string) config('services.stripe.secret');

            // This is a demo shop, so a key that moves real money is refused
            if (preg_match('/^(sk|rk)_test_/', $secret) !== 1) {
                throw new RuntimeException('STRIPE_SECRET is missing or is not a test key.');
            }

            $stripe = new StripeClient(['api_key' => $secret, 'max_network_retries' => 1]);

            return CheckoutSession::fromStripe($question($stripe->v1->checkout->sessions));
        } catch (ApiErrorException|RuntimeException $exception) {
            report($exception);

            throw new PaymentUnavailableException($exception);
        }
    }

    /** @return array<string, mixed> */
    private function line(string $name, int $price, int $quantity = 1): array
    {
        return [
            'quantity' => $quantity,
            // Yen has no smaller unit, so 4800 means ¥4,800
            'price_data' => ['currency' => 'jpy', 'unit_amount' => $price, 'product_data' => ['name' => $name]],
        ];
    }
}
