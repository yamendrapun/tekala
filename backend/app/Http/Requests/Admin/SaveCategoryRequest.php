<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * For a new category and for a change. A change may contain only some of the fields.
 */
class SaveCategoryRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'slug' => [
                ...$required, 'string', 'max:100', SaveProductRequest::SLUG,
                Rule::unique(Category::class)->ignore($this->route('id')),
            ],
            'name_en' => [...$required, 'string', 'max:100'],
            'name_ja' => [...$required, 'string', 'max:100'],
            'position' => ['integer', 'min:0', 'max:1000'],
        ];
    }
}
