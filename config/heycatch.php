<?php

return [

    /*
    | Whether SongRank still uses HeyCatch at all. The HeyCatch tests only run
    | while this is true: set HEYCATCH_INSTALLED=false after leaving HeyCatch
    | and its test folder is skipped.
    */

    'installed' => env('HEYCATCH_INSTALLED', true),

    /*
    | Server-side business events go over plain HTTP, since the HeyCatch SDK
    | only runs on Node. Only production sends them, so local visits and the
    | test suite never reach the dashboard. The admin dashboard's HeyCatch
    | switch turns both the browser script and these events off.
    */

    'enabled' => env('HEYCATCH_ENABLED', env('APP_ENV') === 'production'),

    'project_key' => env('HEYCATCH_PROJECT_KEY'),

    'ingest_key' => env('HEYCATCH_INGEST_KEY'),

    'capture_url' => 'https://in.heycatch.ai/capture/',

    /*
    | Single-character paths are HeyCatch's channel short links. These letters
    | stand for a platform; every other letter and digit is tagged only with
    | the campaign.
    */

    'short_link_platforms' => [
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
