<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Http\Requests\PaginatedRequest;
use Illuminate\Validation\Rule;

class ListAdminOrdersRequest extends PaginatedRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['string', Rule::enum(OrderStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
