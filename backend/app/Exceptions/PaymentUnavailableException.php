<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/**
 * Stripe doesn't answer or isn't set up. The customer can only try again later.
 */
class PaymentUnavailableException extends ServiceUnavailableHttpException
{
    public function __construct(Throwable $reason)
    {
        parent::__construct(message: __('shop.payment_unavailable'), previous: $reason);
    }
}
