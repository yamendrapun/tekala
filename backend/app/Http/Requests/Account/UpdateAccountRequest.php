<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateAccountRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'locale' => ['sometimes', 'required', 'string', Rule::in(['en', 'ja'])],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user())],
            'password' => ['sometimes', 'required', 'string', Password::min(8)->max(72)],
            // Somebody who finds an open browser must not be able to take the account
            'current_password' => ['bail', Rule::requiredIf($this->isSensitive()), 'nullable', 'string', 'current_password'],
        ];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        return $this->safe()->except('current_password');
    }

    private function isSensitive(): bool
    {
        return $this->has('password') || ($this->has('email') && $this->input('email') !== $this->user()?->email);
    }
}
