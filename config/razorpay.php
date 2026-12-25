<?php

return [
    'key_id' => env('RAZORPAY_KEY_ID'),
    'key_secret' => env('RAZORPAY_KEY_SECRET'),
    'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    'currency' => strtoupper(env('RAZORPAY_CURRENCY', env('PAYPAL_CURRENCY', 'SGD'))),
    'enabled' => (bool) env('RAZORPAY_ENABLED', true),
    'base_url' => 'https://api.razorpay.com/v1',
];
