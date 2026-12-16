<?php

use App\Livewire\SongRank\Setup\ArtistSetup;
use App\Livewire\SongRank\SongRankSetup;
use App\Models\ApplicationDashboard;
use App\Models\Artist;
use App\Models\SearchPick;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    ApplicationDashboard::query()->firstOrFail()->update(['max_artist_releases' => 2]);
});

describe('preselecting an artist from a link', function () {
    it('keeps the artist in the setup address', function () {
        $artist = Artist::factory()->createOne();
        fakeArtistAlbums(preselectCatalog());

        Livewire::actingAs(User::factory()->createOne())
            ->withQueryParams(['type' => 'artist', 'artist' => $artist->artist_id])
            ->test(SongRankSetup::class)
            ->assertSet('artist', $artist->artist_id);
    });

    it('loads the artist and their tracks', function () {
        $artist = Artist::factory()->createOne();
        fakeArtistAlbums(preselectCatalog());

        $component = Livewire::actingAs(User::factory()->createOne())
            ->test(ArtistSetup::class, ['artist' => $artist->artist_id])
            ->assertSet('selectedArtist.id', $artist->artist_id);

        expect($component->get('selectedTracks'))->not->toBeEmpty();
    });

    it('records the pick once', function () {
        $artist = Artist::factory()->createOne();
        fakeArtistAlbums(preselectCatalog());

        Livewire::actingAs(User::factory()->createOne())->test(ArtistSetup::class, ['artist' => $artist->artist_id]);

        expect(SearchPick::query()->count())->toBe(1);
    });

    it('still refuses an artist past the release cap', function () {
        $artist = Artist::factory()->createOne();
        fakeArtistAlbums(preselectCatalog(), releases: 3);

        $component = Livewire::actingAs(User::factory()->createOne())
            ->test(ArtistSetup::class, ['artist' => $artist->artist_id])
            ->assertSet('selectedArtist', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['error']);
    });

    it('sends nothing to Spotify for a user out of rankings', function () {
        $artist = Artist::factory()->createOne();
        Http::fake();

        Livewire::actingAs(userWithRankings(config('billing.ranking_limits.free')))
            ->test(ArtistSetup::class, ['artist' => $artist->artist_id])
            ->assertSet('selectedArtist', null);

        Http::assertNothingSent();
    });

    it('sends nothing to Spotify for an artist we do not hold, or a podcast', function (Closure $spotifyId) {
        Http::fake();

        Livewire::actingAs(User::factory()->createOne())
            ->test(ArtistSetup::class, ['artist' => $spotifyId()])
            ->assertSet('selectedArtist', null);

        Http::assertNothingSent();
    })->with([
        'unknown' => [fn () => str_repeat('a', 22)],
        'podcast' => [fn () => Artist::factory()->createOne(['is_podcast' => true])->artist_id],
    ]);

    it('drops the artist when the ranking type changes', function () {
        $artist = Artist::factory()->createOne();
        fakeArtistAlbums(preselectCatalog());

        Livewire::actingAs(User::factory()->createOne())
            ->withQueryParams(['type' => 'artist', 'artist' => $artist->artist_id])
            ->test(SongRankSetup::class)
            ->dispatch('switch-ranking-type', type: 'playlist')
            ->assertSet('artist', null);
    });
});

/**
 * @return list<array<string, mixed>>
 */
function preselectCatalog(): array
{
    return [
        spotifyAlbumWithTracks('currents-id', 'album', [['let-it-happen-id', 'Let It Happen']]),
        spotifyAlbumWithTracks('eventually-single-id', 'single', [['eventually-id', 'Eventually']]),
    ];
}
