<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * For every list that is sent in pages.
 */
class PaginatedRequest extends FormRequest
{
    private const int DEFAULT_PER_PAGE = 12;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1', 'max:100000'],
            'per_page' => ['integer', 'min:1', 'max:50'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', self::DEFAULT_PER_PAGE);
    }
}
