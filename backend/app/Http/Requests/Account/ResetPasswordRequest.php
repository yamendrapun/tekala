<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            // bcrypt ignores everything after 72 characters
            'password' => ['required', 'string', Password::min(8)->max(72)],
        ];
    }

    /** @return array{email: string, token: string, password: string} */
    public function credentials(): array
    {
        return [
            'email' => $this->string('email')->value(),
            'token' => $this->string('token')->value(),
            // Not string(), which could change it
            'password' => $this->validated('password'),
        ];
    }
}
