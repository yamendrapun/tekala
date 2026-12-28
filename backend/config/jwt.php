<?php

/*
 * Only what differs from the package. The other settings are in
 * vendor/php-open-source-saver/jwt-auth/config/config.php.
 */
return [

    // Signs the access tokens. Make one with: php artisan jwt:secret
    'secret' => env('JWT_SECRET'),

    // Minutes. Short, because an access token is hard to take back.
    'ttl' => 15,

    // Days that a customer stays logged in without visiting the shop
    'refresh_days' => 14,

    // Seconds in which a refresh token still works after it was used. A page that
    // is reloaded at a bad moment, or a second tab, may send the same one twice.
    'refresh_grace' => 30,

];
