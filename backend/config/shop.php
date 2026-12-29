<?php

/*
 * The rules of the shop. Prices are whole yen and include tax.
 */
return [

    // For the live demo, where everybody knows the password of the demo accounts. They can
    // then look at everything, but not change the account or anything in the admin part.
    'demo' => (bool) env('DEMO_MODE', false),

    // The finished website, which "composer website" puts here
    'website' => resource_path('website.html'),

    'demo_accounts' => ['customer@example.com', 'admin@example.com'],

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
