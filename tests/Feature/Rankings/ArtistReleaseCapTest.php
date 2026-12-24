<?php

use App\Livewire\SongRank\Setup\ArtistSetup;
use App\Models\ApplicationDashboard;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    ApplicationDashboard::query()->firstOrFail()->update(['max_artist_releases' => 2]);
});

describe('an artist past the release cap', function () {
    it('is refused before the discography is walked', function () {
        fakeArtistAlbums(twoAlbumCatalog(), releases: 3);

        $component = rankingSetupPickingTameImpala();

        $component
            ->assertSet('selectedArtist', null)
            ->assertSet('appearsOnCount', 0);

        expect(collect($component->get('selectedTracks')))->toBeEmpty()
            ->and(alertsFrom($component)->pluck('icon')->all())->toBe(['error']);

        Http::assertNotSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.spotify.com/v1/albums'));
    });

    it('loads an artist sitting exactly on the cap', function () {
        fakeArtistAlbums(twoAlbumCatalog(), releases: 2);

        $component = rankingSetupPickingTameImpala();

        $component->assertSet('selectedArtist.id', 'tame-impala-id');

        expect($component->get('selectedTracks')->pluck('id')->all())->toBe(['let-it-happen-id', 'eventually-id'])
            ->and(alertsFrom($component))->toBeEmpty();
    });

    it('follows the cap set in the admin panel', function () {
        fakeArtistAlbums(twoAlbumCatalog(), releases: 3);

        expect(ApplicationDashboard::maxArtistReleases())->toBe(2);

        ApplicationDashboard::query()->firstOrFail()->update(['max_artist_releases' => 3]);

        rankingSetupPickingTameImpala()->assertSet('selectedArtist.id', 'tame-impala-id');
    });

    it('loads as before when Spotify will not say how big the catalog is', function () {
        Http::fake([
            'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
            'https://api.spotify.com/v1/artists/*/albums*' => fn (Request $request) => (int) $request['limit'] === 1
                ? Http::response(status: 500)
                : Http::response(['total' => 2, 'items' => [['id' => 'currents-id'], ['id' => 'eventually-single-id']]]),
            'https://api.spotify.com/v1/albums*' => Http::response(['albums' => twoAlbumCatalog()]),
        ]);

        rankingSetupPickingTameImpala()->assertSet('selectedArtist.id', 'tame-impala-id');
    });
});

describe('an artist with only compilations', function () {
    it('is refused before the discography is walked', function () {
        fakeCompilationsOnlyArtist(86);

        $component = rankingSetupPickingTameImpala();

        $component->assertSet('selectedArtist', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['error']);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'include_groups=compilation'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'limit=50'));
    });

    it('goes on to the usual track check when there are no compilations either', function () {
        fakeCompilationsOnlyArtist(0);

        $component = rankingSetupPickingTameImpala();

        $component->assertSet('selectedArtist', null);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'limit=50'));
    });

    it('is never asked about for an artist with releases of their own', function () {
        fakeArtistAlbums(twoAlbumCatalog(), releases: 2);

        rankingSetupPickingTameImpala()->assertSet('selectedArtist.id', 'tame-impala-id');

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'include_groups=compilation'));
    });
});

function rankingSetupPickingTameImpala(): Testable
{
    return Livewire::actingAs(User::factory()->createOne())
        ->test(ArtistSetup::class)
        ->set('searchedArtists', collect([['id' => 'tame-impala-id', 'name' => 'Tame Impala', 'cover' => 'https://example.test/tame-impala.png']]))
        ->call('loadArtistSongs', 'tame-impala-id');
}

/**
 * @return list<array<string, mixed>>
 */
function twoAlbumCatalog(): array
{
    return [
        spotifyAlbumWithTracks('currents-id', 'album', [['let-it-happen-id', 'Let It Happen']]),
        spotifyAlbumWithTracks('eventually-single-id', 'single', [['eventually-id', 'Eventually']]),
    ];
}
