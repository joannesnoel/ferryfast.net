<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Note: Dynamic CORS for operator domains is handled by the DynamicCors 
    | middleware. This config is used as a fallback for static origins.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:3001',
        'http://localhost:3000',
        'http://127.0.0.1:3001',
        'http://127.0.0.1:3000',
        'http://192.168.0.250:3001',
        'http://192.168.0.250:3000',
        env('FRONTEND_URL', 'http://localhost:3001'),
    ],

    // Subdomain patterns for operator domains
    'allowed_origins_patterns' => [
        '#^https?://[a-z0-9-]+\.ferryfast\.net$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Content-Disposition'],

    'max_age' => 86400, // 24 hours

    'supports_credentials' => true,

    /*
    |--------------------------------------------------------------------------
    | Additional Configuration for Dynamic CORS
    |--------------------------------------------------------------------------
    */
    
    // Additional origins from environment (comma-separated)
    'additional_origins' => env('CORS_ADDITIONAL_ORIGINS', ''),
    
    // Platform domain for subdomain matching
    'platform_domain' => env('PLATFORM_DOMAIN', 'ferryfast.net'),

];

