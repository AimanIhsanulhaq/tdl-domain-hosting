<?php

return [

    'environment' => env('COMMERCE_ENV', 'sandbox'),

    'currency' => env('COMMERCE_CURRENCY', 'PKR'),

    'pricing' => [

        'usd_to_pkr_rate' => env('COMMERCE_USD_TO_PKR_RATE'),

    ],

    'cart' => [

        'max_items' => 20,

        'quote_validity_minutes' => 5,

    ],

];