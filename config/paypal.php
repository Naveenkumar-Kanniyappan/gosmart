<?php

return [
    'enabled' => (bool) env('PAYPAL_ENABLED', false),
    'mode' => env('PAYPAL_MODE', 'sandbox'),
    'client_id' => env('PAYPAL_CLIENT_ID'),
    'client_secret' => env('PAYPAL_CLIENT_SECRET'),
    // ISO code PayPal charges in; set PAYPAL_CURRENCY in .env (defaults to USD, the previous hard-coded value).
    'currency' => strtoupper(env('PAYPAL_CURRENCY', 'USD')),
];
