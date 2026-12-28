<?php

namespace App\Http\Controllers\Api;

use App\Actions\ProductIdeas\CastVote;
use App\Actions\ProductIdeas\ListProductIdeas;
use App\Enums\IdeaStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIdeas\ListProductIdeasRequest;
use App\Http\Resources\PaginatedCollection;
use App\Http\Resources\ProductIdeaResource;
use App\Models\ProductIdea;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

class ProductIdeaController extends Controller
{
    /**
     * Works without a login. A customer who sends a token also sees their own votes.
     */
    public function index(ListProductIdeasRequest $request, ListProductIdeas $listIdeas): PaginatedCollection
    {
        $ideas = $listIdeas->handle(
            $request->validated(),
            $request->perPage(),
            [IdeaStatus::Open, IdeaStatus::Planned],
            $request->user(),
        );

        return new PaginatedCollection($ideas, ProductIdeaResource::class);
    }

    public function vote(#[CurrentUser] User $user, int $id, CastVote $castVote): ProductIdeaResource
    {
        $castVote->handle($user, $id, wants: true);

        return $this->show($user, $id);
    }

    public function unvote(#[CurrentUser] User $user, int $id, CastVote $castVote): ProductIdeaResource
    {
        $castVote->handle($user, $id, wants: false);

        return $this->show($user, $id);
    }

    /** The answer has the new number of votes, so the website needs no second request. */
    private function show(User $user, int $id): ProductIdeaResource
    {
        return new ProductIdeaResource(ProductIdea::withVotes($user)->with('product')->findOrFail($id));
    }
}
