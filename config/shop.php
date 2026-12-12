<?php

return [
    'gst_rate' => 0.09,
    'support_email' => env('MAIL_FROM_ADDRESS'),
    'support_phone' => env('SUPPORT_PHONE', '+65 88212377'),
    'whatsapp_number' => env('WHATSAPP_NUMBER', '6588212377'),
    'address' => env('STORE_ADDRESS', '3007 UBI RD 1, #06-428, S408701'),
    'country' => 'Singapore',
    'postal_code_length' => 6,
    'default_delivery_days' => 5,
];
