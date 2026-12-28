<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;

/**
 * A list in pages, as described in docs/api.md.
 */
class PaginatedCollection extends AnonymousResourceCollection
{
    /**
     * Leaves out what Laravel adds for its own page buttons.
     *
     * @param  array<string, mixed>  $paginated
     * @param  array{links: array<string, mixed>, meta: array<string, mixed>}  $default
     * @return array<string, array<string, mixed>>
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'links' => $default['links'],
            'meta' => Arr::only($default['meta'], ['current_page', 'last_page', 'per_page', 'total']),
        ];
    }
}
