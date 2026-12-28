<?php

namespace App\Http\Requests\Admin;

use App\Enums\IdeaStatus;
use App\Enums\Origin;
use App\Models\Product;
use App\Models\ProductIdea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * For a new idea and for a change. A change may contain only some of the fields.
 */
class SaveProductIdeaRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $isChange = $this->isMethod('PATCH');
        $required = $isChange ? ['sometimes', 'required'] : ['required'];

        return [
            // A sold-out craft that could come back, or the new craft when it arrives
            'product_id' => [
                'nullable', 'integer', Rule::exists(Product::class, 'id'),
                // Two votes about the same craft would split its voters
                Rule::unique(ProductIdea::class)
                    ->whereNot('status', IdeaStatus::InShop->value)
                    ->ignore($this->route('id')),
            ],
            'name_en' => [...$required, 'string', 'max:100'],
            'name_ja' => [...$required, 'string', 'max:100'],
            'description_en' => [...$required, 'string', 'max:5000'],
            'description_ja' => [...$required, 'string', 'max:5000'],
            'origin' => [...$required, 'string', Rule::enum(Origin::class)],
            // A new idea has no voters to tell, so it can't start in the shop
            'status' => ['string', $isChange ? Rule::enum(IdeaStatus::class) : Rule::enum(IdeaStatus::class)->except(IdeaStatus::InShop)],
        ];
    }
}
