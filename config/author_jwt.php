<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Author JWT settings
    |--------------------------------------------------------------------------
    |
    | Used only by the Author authentication API (routes/author.php).
    | The secret signs access tokens (HS256) and hashes stored refresh
    | tokens. It must be at least 32 characters. Generate one with:
    |     openssl rand -base64 48
    |
    */

    'secret' => env('AUTHOR_JWT_SECRET'),

    'issuer' => env('AUTHOR_JWT_ISSUER', env('APP_URL', 'bori-journal')),

    'audience' => env('AUTHOR_JWT_AUDIENCE', 'author-api'),

    // Access token lifetime in seconds (default 15 minutes)
    'access_ttl' => (int) env('AUTHOR_JWT_ACCESS_TTL', 900),

    // Refresh token lifetime in seconds (default 14 days)
    'refresh_ttl' => (int) env('AUTHOR_JWT_REFRESH_TTL', 1209600),

    // Allowed clock difference in seconds when checking exp / nbf / iat
    'leeway' => (int) env('AUTHOR_JWT_LEEWAY', 30),

];
