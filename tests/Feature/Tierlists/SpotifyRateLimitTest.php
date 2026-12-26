<?php

use App\Livewire\Tierlist\Setup\AlbumSetup;
use App\Livewire\Tierlist\Setup\TrackSetup;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Sleep::fake();
});

describe('importing a discography while Spotify is rate limiting us', function () {
    it('stops at the release count', function (string $setup) {
        fakeRateLimitedArtist(count: spotifyRateLimit(3600));

        $component = rateLimitedDiscographyOf($setup)->assertSet('selectedArtist', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['warning']);

        Http::assertSentCount(2);
    })->with(['by album' => [AlbumSetup::class], 'by track' => [TrackSetup::class]]);

    it('adds no tracks when a batch is missing', function () {
        fakeRateLimitedArtist(batches: [null, spotifyRateLimit(3600)]);

        $component = rateLimitedDiscographyOf(TrackSetup::class)->assertSet('selectedArtist', null);

        expect($component->get('bank'))->toBeEmpty()
            ->and(alertsFrom($component)->pluck('icon')->all())->toBe(['warning']);
    });

    it('shows no albums when a page is missing', function () {
        Http::fake([
            'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
            'https://api.spotify.com/v1/artists/*' => fn (Request $request) => str_contains($request->url(), 'offset=50')
                ? spotifyRateLimit(3600)
                : Http::response(['total' => 51, 'items' => [spotifyAlbum()]]),
        ]);

        $component = rateLimitedDiscographyOf(AlbumSetup::class)
            ->assertSet('selectedArtist', null)
            ->assertSet('searchResults', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['warning']);
    });
});

/**
 * @param  class-string<AlbumSetup|TrackSetup>  $setup
 */
function rateLimitedDiscographyOf(string $setup): Testable
{
    return Livewire::actingAs(User::factory()->createOne())
        ->test($setup)
        ->call('switchMode', 'artist')
        ->set('artistResults', [['id' => 'tame-impala-id', 'name' => 'Tame Impala', 'cover' => 'https://example.test/tame-impala.png']])
        ->call('loadDiscography', 'tame-impala-id');
}
