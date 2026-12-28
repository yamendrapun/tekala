<?php

namespace App\Mail;

/**
 * The payment arrived.
 */
class OrderPaid extends OrderMail
{
    protected function texts(): string
    {
        return 'order_paid';
    }
}
