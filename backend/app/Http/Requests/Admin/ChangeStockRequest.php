<?php

namespace App\Http\Requests\Admin;

use App\Enums\StockReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStockRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $isRestock = $this->input('reason') === StockReason::Restock->value;

        return [
            // How many come or go, and not the new number. A sale in the same moment
            // would otherwise be overwritten.
            'change' => ['required', 'integer', Rule::notIn([0]), $isRestock ? 'min:1' : 'min:-10000', 'max:10000'],
            // The other reasons belong to orders
            'reason' => ['required', 'string', Rule::in([StockReason::Restock->value, StockReason::Correction->value])],
        ];
    }
}
