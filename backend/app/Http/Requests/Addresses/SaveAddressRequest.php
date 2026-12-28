<?php

namespace App\Http\Requests\Addresses;

use App\Support\Prefectures;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * For a new address and for a change. A change may contain only some of the fields.
 */
class SaveAddressRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$required, 'string', 'max:100'],
            'phone' => [...$required, 'string', 'regex:/^0\d{9,10}$/'],
            'postal_code' => [...$required, 'string', 'regex:/^\d{3}-\d{4}$/'],
            'prefecture' => [...$required, 'string', Rule::in(Prefectures::ALL)],
            'city' => [...$required, 'string', 'max:100'],
            'line1' => [...$required, 'string', 'max:200'],
            'line2' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * Japanese keyboards often type wide digits, and people write numbers with or
     * without hyphens. All of these are fine and saved in the same way.
     */
    protected function prepareForValidation(): void
    {
        foreach (['phone', 'postal_code'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $digits = (string) preg_replace('/[\s\-‐−–ー()]/u', '', mb_convert_kana($value, 'as'));

                $this->merge([$field => $field === 'postal_code'
                    ? preg_replace('/^(\d{3})(\d{4})$/', '$1-$2', $digits)
                    : $digits]);
            }
        }
    }
}
