<?php

$allowedOrigins = env('CORS_ALLOWED_ORIGINS', '*');

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Native mobile clients do not enforce browser CORS, but the API may also
    | be consumed by the SIMKPL web portal or an internal dashboard. Configure
    | explicit origins in production, for example:
    |
    | CORS_ALLOWED_ORIGINS=https://portal.simkpl.id,https://admin.simkpl.id
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins === '*'
        ? ['*']
        : array_values(array_filter(array_map('trim', explode(',', (string) $allowedOrigins)))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [
        'Content-Disposition',
        'X-Export-Filename',
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
    ],

    'max_age' => 86400,

    'supports_credentials' => false,

];
