<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shopify App Credentials
    |--------------------------------------------------------------------------
    */
    'key'         => env('SHOPIFY_API_KEY'),
    'secret'      => env('SHOPIFY_API_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Scopes
    | Comma-separated in .env, e.g.:
    | SHOPIFY_SCOPES="read_products,write_products,read_orders"
    |--------------------------------------------------------------------------
    */
    'scopes'      => array_values(array_filter(array_map('trim', explode(',', env('SHOPIFY_SCOPES', 'read_products'))))),

    /*
    |--------------------------------------------------------------------------
    | Admin API Version
    | Pin to a specific version for stability
    |--------------------------------------------------------------------------
    */
    'api_version' => env('SHOPIFY_API_VERSION', '2025-07'),

    /*
    |--------------------------------------------------------------------------
    | App URL (used in redirects/webhooks)
    |--------------------------------------------------------------------------
    */
    'app_url'     => env('APP_URL'),

];
