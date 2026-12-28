<?php

namespace App\Actions\Reviews;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class WriteReview
{
    /**
     * @param  array<string, mixed>  $review  Already checked by SaveReviewRequest
     *
     * @throws ConflictHttpException When the customer didn't buy the craft, or has reviewed it
     */
    public function handle(User $user, Product $product, array $review): Review
    {
        if (! $product->wasBoughtBy($user)) {
            throw new ConflictHttpException(__('shop.review_needs_order'));
        }

        // The database refuses a second review, also when both are sent at the same moment
        $saved = $product->reviews()->createOrFirst(['user_id' => $user->id], $review);

        if (! $saved->wasRecentlyCreated) {
            throw new ConflictHttpException(__('shop.reviewed_already'));
        }

        return $saved;
    }
}
