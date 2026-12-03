<?php

use App\Livewire\Tierlist\Setup\AlbumSetup;
use App\Livewire\Tierlist\Setup\TrackSetup;
use App\Models\ApplicationDashboard;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    ApplicationDashboard::query()->firstOrFail()->update(['max_artist_releases' => 2]);
});

describe('an album list seeded from an artist past the cap', function () {
    it('is refused before the discography is paged through', function () {
        fakeDiscography(3, [spotifyAlbum(), spotifyAlbum(['id' => 'slow-rush-id', 'name' => 'The Slow Rush'])]);

        $component = tierlistDiscographyOf(AlbumSetup::class);

        $component
            ->assertSet('selectedArtist', null)
            ->assertSet('searchResults', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['error']);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'limit=50'));
    });

    it('loads an artist sitting exactly on the cap', function () {
        fakeDiscography(2, [spotifyAlbum(), spotifyAlbum(['id' => 'slow-rush-id', 'name' => 'The Slow Rush'])]);

        $component = tierlistDiscographyOf(AlbumSetup::class);

        $component->assertSet('selectedArtist.id', 'tame-impala-id');

        expect($component->get('searchResults')->pluck('id')->all())->toBe(['currents-id', 'slow-rush-id']);
    });
});

describe('a track list seeded from an artist past the cap', function () {
    it('is refused before any album is opened', function () {
        fakeArtistAlbums(cappedTrackCatalog(), releases: 3);

        $component = tierlistDiscographyOf(TrackSetup::class);

        $component->assertSet('selectedArtist', null);

        expect($component->get('bank'))->toBeEmpty()
            ->and(alertsFrom($component)->pluck('icon')->all())->toBe(['error']);

        Http::assertNotSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.spotify.com/v1/albums'));
    });

    it('loads an artist sitting exactly on the cap', function () {
        fakeArtistAlbums(cappedTrackCatalog(), releases: 2);

        $component = tierlistDiscographyOf(TrackSetup::class);

        expect($component->get('bank')->pluck('id')->all())->toBe(['let-it-happen-id', 'eventually-id']);
    });
});

describe('a list seeded from an artist with only compilations', function () {
    it('is refused before the discography is paged through', function (string $setup) {
        fakeCompilationsOnlyArtist(86);

        $component = tierlistDiscographyOf($setup);

        $component->assertSet('selectedArtist', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['error']);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'include_groups=compilation'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'limit=50'));
    })->with(['by album' => [AlbumSetup::class], 'by track' => [TrackSetup::class]]);

    it('goes on to the usual load when there are no compilations either', function (string $setup) {
        fakeCompilationsOnlyArtist(0);

        tierlistDiscographyOf($setup);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'limit=50'));
    })->with(['by album' => [AlbumSetup::class], 'by track' => [TrackSetup::class]]);
});

/**
 * @param  class-string<AlbumSetup|TrackSetup>  $setup
 */
function tierlistDiscographyOf(string $setup): Testable
{
    return Livewire::actingAs(User::factory()->createOne())
        ->test($setup)
        ->call('switchMode', 'artist')
        ->set('artistResults', [['id' => 'tame-impala-id', 'name' => 'Tame Impala', 'cover' => 'https://example.test/tame-impala.png']])
        ->call('loadDiscography', 'tame-impala-id');
}

/**
 * @return list<array<string, mixed>>
 */
function cappedTrackCatalog(): array
{
    return [
        spotifyAlbumWithTracks('currents-id', 'album', [['let-it-happen-id', 'Let It Happen']]),
        spotifyAlbumWithTracks('eventually-single-id', 'single', [['eventually-id', 'Eventually']]),
    ];
}
