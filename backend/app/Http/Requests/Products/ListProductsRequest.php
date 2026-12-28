<?php

namespace App\Http\Requests\Products;

use App\Enums\Origin;
use App\Http\Requests\PaginatedRequest;
use App\Models\Category;
use Illuminate\Validation\Rule;

class ListProductsRequest extends PaginatedRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['string', Rule::exists(Category::class, 'slug')],
            'origin' => ['string', Rule::enum(Origin::class)],
            'min_price' => ['integer', 'min:0'],
            'max_price' => ['integer', 'min:0', Rule::when($this->filled('min_price'), 'gte:min_price')],
            'in_stock' => ['boolean'],
            'sort' => ['string', Rule::in(['created_at', '-created_at', 'price', '-price'])],
        ];
    }
}
