<?php

/*
 * The rules of the shop. Prices are whole yen and include tax.
 */
return [

    'shipping_fee' => 600,

    'free_shipping_from' => 10_000,

    'tax_percent' => 10,

    // How long a craft is kept for a customer who has not paid yet
    'payment_minutes' => 30,

    'max_addresses' => 10,

];
