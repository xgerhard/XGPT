<?php

return [

    'dsn' => env('SENTRY_LARAVEL_DSN'),

    // Requests contain chat messages and secrets, like the X-Origin-Secret header and bot tokens
    'data_collection' => [
        'user_info' => false,
        'cookies' => ['mode' => 'off'],
        'http_headers' => ['mode' => 'off'],
        'http_bodies' => [],
        'url_query_params' => ['mode' => 'off'],
        'database_query_data' => false,
        'stack_frame_variables' => false,
    ],

];
