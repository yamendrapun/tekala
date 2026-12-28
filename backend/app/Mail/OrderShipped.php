<?php

namespace App\Mail;

/**
 * The parcel is on its way.
 */
class OrderShipped extends OrderMail
{
    protected function texts(): string
    {
        return 'order_shipped';
    }
}
