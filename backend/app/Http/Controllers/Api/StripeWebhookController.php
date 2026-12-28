<?php

namespace App\Http\Controllers\Api;

use App\Actions\Orders\MarkOrderPaid;
use App\Http\Controllers\Controller;
use App\Services\CheckoutSession;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    /**
     * Stripe reports what happened to a payment.
     */
    public function __invoke(Request $request, MarkOrderPaid $markOrderPaid): Response
    {
        $secret = (string) config('services.stripe.webhook_secret');

        // Anybody could sign a message with an empty secret
        abort_if($secret === '', 503);

        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (SignatureVerificationException|UnexpectedValueException) {
            abort(400, 'This message is not from Stripe.');
        }

        $isAboutPayment = in_array($event->type, [
            Event::CHECKOUT_SESSION_COMPLETED,
            Event::CHECKOUT_SESSION_ASYNC_PAYMENT_SUCCEEDED,
        ], true);

        $session = $event->data->object;

        if ($isAboutPayment && $session instanceof Session) {
            $markOrderPaid->handle(CheckoutSession::fromStripe($session));
        }

        // Also for messages the shop doesn't need. Otherwise Stripe sends them again.
        return response()->noContent();
    }
}
