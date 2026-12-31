<?php

return [

    'enabled' => env('ANALYTICS_ENABLED', env('APP_ENV') === 'production'),

    'key' => env('ANALYTICS_KEY'),

    'host' => env('ANALYTICS_HOST', 'https://us.i.posthog.com'),

    /* Single-letter short links and the platform each one is shared on. */
    'short_links' => [
        'x' => 'x',
        'f' => 'facebook',
        'i' => 'instagram',
        'r' => 'reddit',
        'l' => 'linkedin',
        't' => 'tiktok',
        'y' => 'youtube',
        'h' => 'threads',
        'p' => 'pinterest',
    ],

];
