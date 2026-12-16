<?php

use App\Actions\Artists\RebuildArtistPage;
use App\Models\ApplicationDashboard;
use App\Models\Artist;
use App\Models\ArtistPage;
use App\Models\Ranking;
use App\Models\Song;
use Illuminate\Support\Collection;

/**
 * A public, finished ranking of the artist holding exactly these songs, first to last.
 *
 * @param  list<string>  $titles
 */
function publicArtistRanking(Artist $artist, array $titles, array $attributes = []): Ranking
{
    $ranking = publicCompletedRanking($artist, $attributes);

    $ranking->songs()->forceDelete();

    collect($titles)->each(fn (string $title, int $index) => Song::factory()->create([
        'ranking_id' => $ranking->getKey(),
        'artist_id' => $artist->getKey(),
        'title' => $title,
        'rank' => $index + 1,
    ]));

    return $ranking->load('songs');
}

/**
 * Song titles numbered from one, for rankings whose only job is to be long.
 *
 * @return list<string>
 */
function fillerSongTitles(int $count, string $prefix = 'Filler'): array
{
    return collect(range(1, $count))->map(fn (int $number) => "{$prefix} {$number}")->all();
}

function rebuiltArtistPage(Artist $artist): ?ArtistPage
{
    return (new RebuildArtistPage)->handle($artist);
}

/**
 * The scored titles of an artist's page, top first.
 *
 * @return Collection<int, string>
 */
function artistPageTitles(Artist $artist): Collection
{
    return rebuiltArtistPage($artist)?->trackScores->pluck('title') ?? collect();
}

/**
 * An artist with a rebuilt page that has enough rankings to be published.
 *
 * @param  list<string>  $titles
 */
function artistWithPublishedPage(string $name = 'Published Artist', array $titles = ['One', 'Two', 'Three', 'Four']): Artist
{
    $artist = Artist::factory()->createOne(['artist_name' => $name]);

    collect(range(1, ApplicationDashboard::minArtistPageRankings()))
        ->each(fn () => publicArtistRanking($artist, array_values($titles)));

    rebuiltArtistPage($artist);

    return $artist->load('page');
}
