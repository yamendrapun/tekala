<?php

namespace App\Services;

use Stripe\Checkout\Session;

/**
 * What the shop needs to know about a payment page of Stripe.
 */
readonly class CheckoutSession
{
    public function __construct(
        public string $id,
        public bool $isOpen,
        public bool $isExpired,
        public bool $isPaid,
        public int $total,
        public ?string $url = null,
        public ?string $paymentIntentId = null,
    ) {}

    public static function fromStripe(Session $session): self
    {
        return new self(
            id: $session->id,
            isOpen: $session->status === Session::STATUS_OPEN,
            isExpired: $session->status === Session::STATUS_EXPIRED,
            isPaid: $session->payment_status === Session::PAYMENT_STATUS_PAID,
            total: (int) $session->amount_total,
            url: $session->url,
            paymentIntentId: is_string($session->payment_intent) ? $session->payment_intent : null,
        );
    }
}
