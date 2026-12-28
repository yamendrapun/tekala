<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the customer that the payment arrived. Written in the language of the account.
 */
class OrderPaid extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public readonly Order $order)
    {
        // Not before the order is really saved as paid
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.order_paid.subject', ['number' => $this->order->number]));
    }

    public function content(): Content
    {
        $this->order->load('items');

        return new Content(markdown: 'mail.order-paid', with: [
            'url' => config('app.url').'/orders/'.$this->order->number,
        ]);
    }
}
