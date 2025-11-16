<?php

return [

    /*
    |--------------------------------------------------------------------------
    | JWT Secret Keys
    |--------------------------------------------------------------------------
    |
    | These keys are used to sign and verify JWT tokens. Make sure to set
    | these in your .env file and keep them secure.
    |
    */

    'jwt_secret' => env('JWT_SECRET', 'your-secret-key'),
    'jwt_refresh_secret' => env('JWT_REFRESH_SECRET', 'your-refresh-secret-key'),

    /*
    |--------------------------------------------------------------------------
    | JWT Token Expiry
    |--------------------------------------------------------------------------
    |
    | Define how long access and refresh tokens should remain valid.
    | Values are in seconds.
    |
    */

    'jwt_access_token_expiry' => env('JWT_ACCESS_TOKEN_EXPIRY', 3600), // 1 hour
    'jwt_refresh_token_expiry' => env('JWT_REFRESH_TOKEN_EXPIRY', 604800), // 7 days

];
