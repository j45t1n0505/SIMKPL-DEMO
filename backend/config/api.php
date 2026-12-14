<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mobile API Settings
    |--------------------------------------------------------------------------
    |
    | These values are used by the SIMKPL mobile REST API. Tokens are issued
    | through Laravel Sanctum and can be revoked from the profile screen.
    |
    */

    'version' => 'v1',

    'token_expiration_days' => (int) env('API_TOKEN_EXPIRATION_DAYS', 30),

    'default_per_page' => (int) env('API_DEFAULT_PER_PAGE', 15),

    'max_per_page' => (int) env('API_MAX_PER_PAGE', 100),

    'login_rate_limit' => (int) env('API_LOGIN_RATE_LIMIT', 5),

];
