<?php

namespace App\Http\Controllers\Api;

use App\Actions\Reviews\WriteReview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ListReviewsRequest;
use App\Http\Requests\Reviews\SaveReviewRequest;
use App\Http\Resources\PaginatedCollection;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    public function index(ListReviewsRequest $request, string $slug): PaginatedCollection
    {
        $reviews = $this->product($slug)
            ->reviews()
            ->with('user')
            ->when($request->validated('rating'), fn (Builder $query, int|string $rating) => $query->where('rating', $rating))
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return new PaginatedCollection($reviews, ReviewResource::class);
    }

    public function store(SaveReviewRequest $request, #[CurrentUser] User $user, string $slug, WriteReview $writeReview): JsonResponse
    {
        $review = $writeReview->handle($user, $this->product($slug), $request->validated());

        return ReviewResource::make($review->setRelation('user', $user))->response()->setStatusCode(201);
    }

    public function update(SaveReviewRequest $request, #[CurrentUser] User $user, int $id): ReviewResource
    {
        $review = $this->ownReview($user, $id);
        $review->update($request->validated());

        return new ReviewResource($review->setRelation('user', $user));
    }

    public function destroy(#[CurrentUser] User $user, int $id): Response
    {
        $this->ownReview($user, $id)->delete();

        return response()->noContent();
    }

    private function product(string $slug): Product
    {
        return Product::published()->where('slug', $slug)->firstOrFail();
    }

    /** Another customer's review gives 404. */
    private function ownReview(User $user, int $id): Review
    {
        return $user->reviews()->findOrFail($id);
    }
}
