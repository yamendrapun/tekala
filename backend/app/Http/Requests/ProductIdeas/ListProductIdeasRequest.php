<?php

namespace App\Http\Requests\ProductIdeas;

use App\Enums\IdeaStatus;
use App\Http\Requests\PaginatedRequest;
use Illuminate\Validation\Rule;

class ListProductIdeasRequest extends PaginatedRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['string', Rule::enum(IdeaStatus::class)],
            'sort' => ['string', Rule::in(['votes', '-votes', 'created_at', '-created_at'])],
        ];
    }
}
