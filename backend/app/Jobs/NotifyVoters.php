<?php

namespace App\Jobs;

use App\Mail\IdeaArrived;
use App\Models\ProductIdea;
use App\Models\Vote;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Prepares one email for everybody who voted. This runs in the queue, so that the admin
 * doesn't wait for hundreds of emails.
 */
class NotifyVoters implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly ProductIdea $idea) {}

    public function handle(): void
    {
        $votes = $this->idea->votes()->whereNull('notified_at')->with('user')->lazyById(100);

        foreach ($votes as $vote) {
            // The queue is in the same database, so the mark and the email are saved
            // together. If this stops halfway, the next try goes on with the others.
            DB::transaction(function () use ($vote): void {
                $isMine = Vote::whereKey($vote->id)->whereNull('notified_at')->update(['notified_at' => now()]) === 1;

                if ($isMine && $vote->user !== null) {
                    Mail::to($vote->user)->queue(new IdeaArrived($this->idea));
                }
            });
        }
    }
}
