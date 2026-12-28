<?php

namespace App\Mail;

use App\Models\ProductIdea;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A craft that the customer voted for is in the shop.
 */
class IdeaArrived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly ProductIdea $idea) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.idea_arrived.subject', ['name' => $this->idea->translated('name')]));
    }

    public function content(): Content
    {
        $slug = $this->idea->product()->value('slug');

        return new Content(markdown: 'mail.idea-arrived', with: [
            'name' => $this->idea->translated('name'),
            // The craft may have been deleted since
            'url' => config('app.url').($slug === null ? '' : '/products/'.$slug),
        ]);
    }
}
