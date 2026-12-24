<?php

use App\Livewire\SongRank\Setup\ArtistSetup;
use App\Models\Artist;
use App\Models\SearchPick;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Sleep::fake();
});

describe('loading an artist while Spotify is rate limiting us', function () {
    it('waits as long as Spotify asks, then loads everything', function () {
        fakeRateLimitedArtist(batches: [spotifyRateLimit(3)]);

        $component = rankingSetupDuringRateLimit();

        expect($component->get('selectedTracks'))->toHaveCount(40)
            ->and(alertsFrom($component))->toBeEmpty();

        Sleep::assertSequence([Sleep::for(3)->seconds()]);
    });

    it('stops at the release count when the wait is too long', function () {
        fakeRateLimitedArtist(count: spotifyRateLimit(3600));

        $component = rankingSetupDuringRateLimit()->assertSet('selectedArtist', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['warning'])
            ->and(SearchPick::query()->count())->toBe(1);

        Sleep::assertNeverSlept();
        Http::assertSentCount(2);
    });

    it('refuses a catalog with a batch missing', function (int $status) {
        fakeRateLimitedArtist(batches: [null, Http::response(status: $status, headers: ['Retry-After' => 3600])]);

        $component = rankingSetupDuringRateLimit()->assertSet('selectedArtist', null);

        expect(collect($component->get('selectedTracks')))->toBeEmpty()
            ->and(alertsFrom($component)->pluck('icon')->all())->toBe(['warning']);
    })->with([429, 500]);

    it('shares one waiting budget across the whole load', function () {
        fakeRateLimitedArtist(batches: [spotifyRateLimit(6), null, spotifyRateLimit(6)]);

        $component = rankingSetupDuringRateLimit()->assertSet('selectedArtist', null);

        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['warning']);

        Sleep::assertSequence([Sleep::for(6)->seconds()]);
    });

    it('asks for each page of releases once', function () {
        fakeRateLimitedArtist();

        rankingSetupDuringRateLimit();

        expect(Http::recorded(fn ($request) => str_contains($request->url(), 'limit=50')))->toHaveCount(1);
    });
});

function rankingSetupDuringRateLimit(): Testable
{
    return Livewire::actingAs(User::factory()->createOne())
        ->test(ArtistSetup::class, ['artist' => Artist::factory()->createOne()->artist_id]);
}
