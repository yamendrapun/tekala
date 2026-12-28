<?php

namespace App\Actions\ProductIdeas;

use App\Enums\IdeaStatus;
use App\Models\ProductIdea;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CastVote
{
    /**
     * Vote, or take the vote back. Doing the same twice changes nothing.
     *
     * @throws ConflictHttpException When the craft is in the shop already
     */
    public function handle(User $user, int $ideaId, bool $wants): void
    {
        DB::transaction(function () use ($user, $ideaId, $wants): void {
            // Locked, so that no vote slips in while the admin puts the craft in the shop.
            // That customer would never get the email.
            $idea = ProductIdea::query()->lockForUpdate()->findOrFail($ideaId);

            if ($idea->status === IdeaStatus::InShop) {
                throw new ConflictHttpException(__('shop.voting_is_over'));
            }

            if ($wants) {
                $idea->votes()->firstOrCreate(['user_id' => $user->id]);
            } else {
                $idea->votes()->where('user_id', $user->id)->delete();
            }
        });
    }
}
