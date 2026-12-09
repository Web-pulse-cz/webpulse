<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/*', 'login', 'logout'],

    'allowed_methods' => ['*'],

    /*
    | Explicit whitelist of origins allowed to make credentialed requests.
    | Combining a '*' wildcard with supports_credentials => true is a real
    | CORS vulnerability (any origin can then read authenticated responses),
    | so this must be a concrete list. Configure it via CORS_ALLOWED_ORIGINS
    | in .env as a comma-separated list (no trailing slashes), e.g.:
    | CORS_ALLOWED_ORIGINS=https://admin.web-pulse.cz,https://web-pulse.cz,https://client-web-pulse.cz,https://luxuryroses.cz
    */
    'allowed_origins' => array_filter(array_map(
        'trim',
        explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:3000,http://localhost:3001,http://localhost:3002'))
    )),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
