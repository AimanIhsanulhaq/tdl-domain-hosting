<?php

return [
    // Explicit sandbox-only opt-in. Never controls live checkout or fulfillment.
    'enabled' => env('PAYMENT_AUTOMATION_ENABLED', false),
];
