<?php

namespace App\Actions\ProductIdeas;

use App\Enums\IdeaStatus;
use App\Jobs\NotifyVoters;
use App\Models\ProductIdea;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UpdateProductIdea
{
    /**
     * When the idea moves to the shop, everybody who voted gets an email.
     *
     * @param  array<string, mixed>  $changes  Already checked by SaveProductIdeaRequest
     *
     * @throws ConflictHttpException
     */
    public function handle(int $ideaId, array $changes): void
    {
        DB::transaction(function () use ($ideaId, $changes): void {
            $idea = ProductIdea::query()->lockForUpdate()->findOrFail($ideaId);
            $wasInShop = $idea->status === IdeaStatus::InShop;
            $idea->fill($changes);

            // The emails are sent and link to the craft, so there is no way back
            if ($wasInShop && $idea->isDirty(['status', 'product_id'])) {
                throw new ConflictHttpException(__('shop.idea_is_finished'));
            }

            $arrives = ! $wasInShop && $idea->status === IdeaStatus::InShop;

            // Nobody should follow the link in the email to a craft they can't buy
            if ($arrives && ! $this->canBeBought($idea)) {
                throw new ConflictHttpException(__('shop.idea_needs_craft'));
            }

            $idea->save();

            if ($arrives) {
                NotifyVoters::dispatch($idea)->afterCommit();
            }
        });
    }

    private function canBeBought(ProductIdea $idea): bool
    {
        return $idea->product()->where('is_published', true)->where('stock', '>', 0)->exists();
    }
}
