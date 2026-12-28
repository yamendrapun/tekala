<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Products\ListProductsRequest;
use Illuminate\Validation\Rule;

/**
 * The same as in the shop, and also by visibility and stock.
 */
class ListAdminProductsRequest extends ListProductsRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'is_published' => ['boolean'],
            'sort' => ['string', Rule::in(['created_at', '-created_at', 'price', '-price', 'stock', '-stock'])],
        ];
    }
}
