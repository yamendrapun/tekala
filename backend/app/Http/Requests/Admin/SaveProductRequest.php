<?php

namespace App\Http\Requests\Admin;

use App\Enums\Origin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * For a new craft and for a change. A change may contain only some of the fields.
 * The stock is not here, because each change of it needs a reason.
 */
class SaveProductRequest extends FormRequest
{
    // Small letters, digits and single hyphens, such as dhaka-scarf
    public const string SLUG = 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/D';

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'category_id' => [...$required, 'integer', Rule::exists(Category::class, 'id')],
            'slug' => [
                ...$required, 'string', 'max:100', self::SLUG,
                Rule::unique(Product::class)->ignore($this->route('id')),
            ],
            'name_en' => [...$required, 'string', 'max:100'],
            'name_ja' => [...$required, 'string', 'max:100'],
            'description_en' => [...$required, 'string', 'max:5000'],
            'description_ja' => [...$required, 'string', 'max:5000'],
            'origin' => [...$required, 'string', Rule::enum(Origin::class)],
            'price' => [...$required, 'integer', 'min:1', 'max:1000000'],
            'is_published' => ['boolean'],
        ];
    }
}
