<?php

namespace App\Http\Requests\Reviews;

use App\Http\Requests\PaginatedRequest;

class ListReviewsRequest extends PaginatedRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'rating' => ['integer', 'min:1', 'max:5'],
        ];
    }
}
