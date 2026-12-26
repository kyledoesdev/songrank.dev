<?php

return [

    /*
    | Where covers and post images are stored. The disk has to be public,
    | since posts link straight to the files. Everything else about the blog
    | is set from the Blog Posts admin page.
    */

    'disk' => env('BLOG_DISK', 'public'),

];
