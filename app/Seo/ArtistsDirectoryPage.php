<?php

namespace App\Seo;

use Laravel\Head\Facades\Head;

final class ArtistsDirectoryPage
{
    public function handle(): void
    {
        $description = 'Find the artists SongRank fans rank most, see who is trending this month, and open each artist page for the community order of their songs.';
        $url = route('artists');

        Head::description($description);
        Head::canonical($url);

        Head::og(
            title: 'Artists',
            description: $description,
            url: $url,
        );

        Head::twitter(
            title: 'Artists',
            description: $description,
        );

        Head::schema([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'Artists',
            'description' => $description,
            'url' => $url,
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('app.name'),
                'url' => config('app.url'),
            ],
        ]);
    }
}
