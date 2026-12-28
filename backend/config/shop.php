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

    // For one craft
    'max_images' => 8,

    // The admin is told when this many or fewer are left
    'low_stock' => 3,

    // Decides when a day starts in the sales numbers. Times are saved in UTC.
    'timezone' => 'Asia/Tokyo',

];
