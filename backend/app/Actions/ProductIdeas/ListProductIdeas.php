<?php

namespace App\Actions\ProductIdeas;

use App\Enums\IdeaStatus;
use App\Models\ProductIdea;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class ListProductIdeas
{
    /**
     * @param  array<string, mixed>  $filters  Already checked by ListProductIdeasRequest
     * @param  list<IdeaStatus>  $statuses  Shown when the request asks for none
     * @return LengthAwarePaginator<int, ProductIdea>
     */
    public function handle(array $filters, int $perPage, array $statuses, ?User $user = null): LengthAwarePaginator
    {
        $sort = $filters['sort'] ?? '-votes';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        return ProductIdea::withVotes($user)
            ->with('product')
            ->whereIn('status', isset($filters['status']) ? [$filters['status']] : $statuses)
            ->orderBy(ltrim($sort, '-') === 'votes' ? 'votes_count' : 'created_at', $direction)
            // Ideas with the same number of votes need a fixed order, or one could be on two pages
            ->orderBy('id', $direction)
            ->paginate($perPage)
            ->withQueryString();
    }
}
