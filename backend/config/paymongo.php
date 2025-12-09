<?php

return [
    /*
    |--------------------------------------------------------------------------
    | PayMongo API Keys
    |--------------------------------------------------------------------------
    |
    | Your PayMongo API keys. Get them from https://dashboard.paymongo.com
    |
    */

    'secret_key' => env('PAYMONGO_SECRET_KEY', ''),
    'public_key' => env('PAYMONGO_PUBLIC_KEY', ''),
    'webhook_secret' => env('PAYMONGO_WEBHOOK_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | PayMongo Mode
    |--------------------------------------------------------------------------
    |
    | Set to 'test' for testing or 'live' for production
    |
    */

    'mode' => env('PAYMONGO_MODE', 'test'),

    /*
    |--------------------------------------------------------------------------
    | PayMongo API URL
    |--------------------------------------------------------------------------
    |
    | The base URL for PayMongo API
    |
    */

    'api_url' => 'https://api.paymongo.com/v1',

    /*
    |--------------------------------------------------------------------------
    | Payment Methods
    |--------------------------------------------------------------------------
    |
    | Available payment methods for checkout
    | Options: card, gcash, grab_pay, paymaya, dob (direct online banking), 
    | billease, atome, qr_ph (QRPh)
    |
    */

    'payment_methods' => [
        'card',
        'gcash',
        'grab_pay',
        'paymaya',
        'dob',
        'dob_ubp',  // UnionBank
    ],

    /*
    |--------------------------------------------------------------------------
    | Checkout Session Settings
    |--------------------------------------------------------------------------
    */

    'checkout' => [
        'send_email_receipt' => true,
        'show_description' => true,
        'show_line_items' => true,
    ],
];
