<?php

namespace App\Mail;

/**
 * The shop cancelled a paid order and gave the money back.
 */
class OrderRefunded extends OrderMail
{
    protected function texts(): string
    {
        return 'order_refunded';
    }
}
