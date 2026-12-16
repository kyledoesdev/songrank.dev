<?php

namespace App\Seo;

use App\Models\ArtistPage;
use App\Models\ArtistTrackScore;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Head\Facades\Head;

final class CommunityArtistPage
{
    /**
     * @param  Collection<int, ArtistTrackScore>  $tracks
     */
    public function handle(ArtistPage $page, Collection $tracks): void
    {
        $artist = $page->artist;
        $url = $artist->pageRoute();
        $title = 'Best '.Str::limit($artist->artist_name, 19).' songs, ranked by fans';
        $description = $this->description($page, $tracks);

        Head::title($title);
        Head::description($description);
        Head::canonical($url);

        Head::og(
            type: 'website',
            title: $title,
            description: $description,
            url: $url,
        );

        Head::twitter(
            card: filled($artist->artist_img) ? 'summary_large_image' : 'summary',
            title: $title,
            description: $description,
        );

        if (filled($artist->artist_img)) {
            Head::ogImage($artist->artist_img, alt: $artist->artist_name);
            Head::twitterImage($artist->artist_img, alt: $artist->artist_name);
        }

        collect($this->schemas($page, $tracks, $url, $description))->each(fn (array $schema) => Head::schema($schema));
    }

    /**
     * @param  Collection<int, ArtistTrackScore>  $tracks
     */
    private function description(ArtistPage $page, Collection $tracks): string
    {
        $name = $page->artist->artist_name;
        $rankings = $page->public_rankings_count;

        $top = $tracks->isNotEmpty()
            ? ' Top 3: '.Str::limit($tracks->take(3)->pluck('title')->join(', ', ' and '), 60).'.'
            : '';

        return Str::limit(
            "Every {$name} song, ranked by fans.{$top} See the full community order, built from {$rankings} ".Str::plural('ranking', $rankings).' on '.config('app.name').'.',
            157,
        );
    }

    /**
     * @param  Collection<int, ArtistTrackScore>  $tracks
     * @return list<array<string, mixed>>
     */
    private function schemas(ArtistPage $page, Collection $tracks, string $url, string $description): array
    {
        $artist = $page->artist;
        $groupId = $url.'#artist';

        return collect([
            array_filter([
                '@type' => 'MusicGroup',
                '@id' => $groupId,
                'name' => $artist->artist_name,
                'image' => $artist->artist_img,
                'url' => $url,
                'sameAs' => [$artist->spotifyUrl()],
            ], fn ($value) => filled($value)),
            array_filter([
                '@type' => 'ItemList',
                'name' => "{$artist->artist_name} songs ranked by fans",
                'description' => $description,
                'url' => $url,
                'dateModified' => $page->built_at?->toIso8601String(),
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => config('app.name'),
                    'url' => config('app.url'),
                ],
                'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
                'numberOfItems' => $tracks->count(),
                'itemListElement' => $tracks
                    ->take(config('artist-pages.page.seo_schema_tracks'))
                    ->map(fn (ArtistTrackScore $track) => [
                        '@type' => 'ListItem',
                        'position' => $track->position,
                        'item' => array_filter([
                            '@type' => 'MusicRecording',
                            'name' => $track->title,
                            'url' => $track->spotify_song_id ? "https://open.spotify.com/track/{$track->spotify_song_id}" : null,
                            'byArtist' => ['@id' => $groupId],
                        ], fn ($value) => filled($value)),
                    ])
                    ->values()
                    ->all(),
            ], fn ($value) => filled($value)),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => config('app.name'), 'item' => route('welcome')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $artist->artist_name, 'item' => $url],
                ],
            ],
        ])
            ->map(fn (array $schema) => ['@context' => 'https://schema.org', ...$schema])
            ->all();
    }
}
