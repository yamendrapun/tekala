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
 * An email about an order, in the language of the account. Each kind has its own texts
 * in lang/.../mail.php.
 */
abstract class OrderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public readonly Order $order)
    {
        // Not before the change to the order is really saved
        $this->afterCommit();
    }

    /** The name of the texts in the language files. */
    abstract protected function texts(): string;

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->say('subject'));
    }

    public function content(): Content
    {
        $this->order->load('items');

        return new Content(markdown: 'mail.order', with: [
            'title' => $this->say('title'),
            'text' => $this->say('text'),
            'url' => config('app.url').'/orders/'.$this->order->number,
        ]);
    }

    private function say(string $name): string
    {
        return __("mail.{$this->texts()}.$name", [
            'number' => $this->order->number,
            'total' => '¥'.number_format($this->order->total),
        ]);
    }
}
