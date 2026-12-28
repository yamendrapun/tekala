<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Warns the owner of an account about a new password or email address.
 */
class AccountChanged extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** @param  'email'|'password'  $change */
    public function __construct(public readonly string $change) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __("mail.{$this->change}_changed.subject"));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.account-changed');
    }
}
