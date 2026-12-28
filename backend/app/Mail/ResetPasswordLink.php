<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Encrypted while it waits in the queue, because the token opens the account.
 */
class ResetPasswordLink extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(private readonly string $email, private readonly string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.reset_password.subject'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reset-password', with: [
            // After the #, because browsers never send that part to a server. This way the
            // token doesn't end up in log files.
            'url' => config('app.url').'/reset-password#'.http_build_query(['token' => $this->token, 'email' => $this->email]),
            'minutes' => config('auth.passwords.users.expire'),
        ]);
    }
}
