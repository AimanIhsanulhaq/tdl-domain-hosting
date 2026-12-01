<?php

use App\Services\Payments\SafepayGateway;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway
    |--------------------------------------------------------------------------
    */

    'default' => env('PAYMENT_DEFAULT_GATEWAY', 'safepay'),

    /*
    |--------------------------------------------------------------------------
    | Registered Payment Gateways
    |--------------------------------------------------------------------------
    */

    'gateways' => [

        'safepay' => [
            'enabled' => env('SAFEPAY_ENABLED', true),
            'driver' => SafepayGateway::class,
            'currencies' => ['PKR'],
        ],

    ],

];