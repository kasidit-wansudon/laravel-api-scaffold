<?php

return [

    // Dates such as "2027-01-31". From deprecated_at on, answers carry a Deprecation header,
    // from sunset_at on the version answers 410.
    'versions' => [
        'v1' => ['deprecated_at' => env('API_V1_DEPRECATED_AT'), 'sunset_at' => env('API_V1_SUNSET_AT'), 'successor' => 'v2'],
        'v2' => [],
    ],

    'locales' => ['en', 'th'],

    'pagination' => ['default' => 20, 'max' => 100],

    // Requests per minute.
    'rate_limits' => [
        'user' => (int) env('API_LIMIT_USER', 120),
        'guest' => (int) env('API_LIMIT_GUEST', 60),
        'credentials_per_account' => 5,
        'credentials_per_ip' => 30,
    ],

    'tokens' => [
        // How long a token opens the API.
        'ttl_minutes' => (int) env('API_TOKEN_TTL', 60),
        // How long after the login it can still be exchanged for a new one.
        'session_days' => (int) env('API_SESSION_DAYS', 30),
    ],

    // Page of your frontend that receives ?token= and &email=.
    'password_reset_url' => env('PASSWORD_RESET_URL', 'http://localhost:3000/reset-password'),

];
