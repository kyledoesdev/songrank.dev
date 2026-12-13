<?php

namespace App\Seo;

use Laravel\Head\Facades\Head;

final class AboutPage
{
    public function handle(): void
    {
        $description = 'SongRank is a free music app made by one developer. Rank songs two at a time, sort artists into tier lists and score albums with music from Spotify.';
        $url = route('about');

        Head::description($description);
        Head::canonical($url);

        Head::og(
            title: 'About',
            description: $description,
            url: $url,
        );

        Head::twitter(
            title: 'About',
            description: $description,
        );
    }
}
