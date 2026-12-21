<?php

return [
    'dynadot' => [
        // Separate from the production/read-only search credentials.
        'sandbox_enabled' => env('DYNADOT_SANDBOX_ENABLED', false),
        'sandbox_api_key' => env('DYNADOT_SANDBOX_API_KEY'),
        // Do not enable until the durable fulfillment service is installed.
        'sandbox_writes_enabled' => env('DYNADOT_SANDBOX_WRITES_ENABLED', false),
    ],
];
