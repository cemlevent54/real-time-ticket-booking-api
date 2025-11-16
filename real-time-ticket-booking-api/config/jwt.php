<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Secret Key
    |--------------------------------------------------------------------------
    |
    | Secret key used to sign JWT tokens.
    | Should be defined as JWT_SECRET in .env file.
    | Use a strong key in production for security.
    |
    */
    'secret' => env('JWT_SECRET', 'your-secret-key-change-this-in-production'),

    /*
    |--------------------------------------------------------------------------
    | JWT Algorithm
    |--------------------------------------------------------------------------
    |
    | JWT token signing algorithm.
    | HS256 (HMAC SHA256) is used by default.
    |
    */
    'algorithm' => env('JWT_ALGORITHM', 'HS256'),

    /*
    |--------------------------------------------------------------------------
    | JWT Token Expiration
    |--------------------------------------------------------------------------
    |
    | JWT token validity period (in seconds).
    | Default: 3600 seconds (1 hour)
    |
    */
    'expiration' => env('JWT_EXPIRATION', 3600),

    /*
    |--------------------------------------------------------------------------
    | JWT Token Refresh Time
    |--------------------------------------------------------------------------
    |
    | Remaining time for token refresh (in seconds).
    | Tokens below this time can be refreshed.
    |
    */
    'refresh_time' => env('JWT_REFRESH_TIME', 300), // 5 minutes
];

