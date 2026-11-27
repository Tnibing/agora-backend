<?php

return [

    /*
    | Only the public site (FRONTEND_URL) may call the API from a browser.
    | Several origins can be given separated by commas.
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(array_map('trim', explode(',', env('FRONTEND_URL', 'http://localhost:5173')))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // The SPA sends a Bearer token, not cookies.
    'supports_credentials' => false,

];
