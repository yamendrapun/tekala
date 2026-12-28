<?php

namespace App\Http\Requests\Orders;

class PlaceOrderRequest extends CartRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'address_id' => ['required', 'integer'],
            // Stops the order when a price changed after the customer saw the cart
            'total' => ['required', 'integer', 'min:0'],
        ];
    }
}
