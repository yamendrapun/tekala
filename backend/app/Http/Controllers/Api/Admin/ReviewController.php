<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ListReviewsRequest;
use App\Http\Resources\Admin\AdminReviewResource;
use App\Http\Resources\PaginatedCollection;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

/**
 * The admin can delete a review, for example an insult, but never change what somebody wrote.
 */
class ReviewController extends Controller
{
    public function index(ListReviewsRequest $request): PaginatedCollection
    {
        $reviews = Review::query()
            ->with(['user', 'product'])
            ->when($request->validated('rating'), fn (Builder $query, int|string $rating) => $query->where('rating', $rating))
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return new PaginatedCollection($reviews, AdminReviewResource::class);
    }

    public function destroy(int $id): Response
    {
        Review::findOrFail($id)->delete();

        return response()->noContent();
    }
}
