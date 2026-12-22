<?php

return [

    /*
    | Where covers and post images are stored. The disk has to be public,
    | since posts link straight to the files.
    */

    'disk' => env('BLOG_DISK', 'public'),

    'posts_per_page' => 12,

    'feed_posts' => 20,

    'words_per_minute' => 220,

    /*
    | A view counts once the post has been on screen for `after_seconds`, at
    | most once per visitor per day. The rows behind that check are pruned
    | after `keep_days`; the total stays on the post.
    */

    'views' => [
        'after_seconds' => 5,
        'keep_days' => 60,
        'bots' => '/bot|crawl|spider|slurp|headless|lighthouse|preview|facebookexternalhit|embedly|curl|wget|python|axios|node-fetch|go-http|java\//i',
    ],

];
