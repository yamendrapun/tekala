<?php

namespace App\Support;

/**
 * Shipping, total and tax. The cart and the order both use this, so they always agree.
 */
readonly class Totals
{
    public int $shippingFee;

    public int $total;

    /** The part of the total that is tax */
    public int $tax;

    public function __construct(public int $subtotal)
    {
        $isFree = $subtotal === 0 || $subtotal >= config()->integer('shop.free_shipping_from');
        $taxPercent = config()->integer('shop.tax_percent');

        $this->shippingFee = $isFree ? 0 : config()->integer('shop.shipping_fee');
        $this->total = $subtotal + $this->shippingFee;
        $this->tax = intdiv($this->total * $taxPercent, 100 + $taxPercent);
    }
}
