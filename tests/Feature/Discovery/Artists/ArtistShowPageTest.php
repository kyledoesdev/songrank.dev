<?php

use App\Enums\Artists\RankingsInterval;
use App\Livewire\Artists\ArtistShow;
use App\Models\ApplicationDashboard;
use App\Models\Artist;
use App\Models\ArtistTrackScore;
use App\Models\Ranking;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

use function Pest\Laravel\get;

beforeEach(function () {
    ApplicationDashboard::query()->firstOrFail()->update(['min_artist_page_rankings' => 2]);
});

describe('who sees the page', function () {
    it('shows a published page', function () {
        $artist = artistWithPublishedPage();

        get($artist->pageRoute())
            ->assertOk()
            ->assertSeeLivewire(ArtistShow::class);
    });

    it('is not found until the artist reaches the ranking threshold', function () {
        $artist = Artist::factory()->createOne(['artist_name' => 'Threshold']);
        publicArtistRanking($artist, ['One', 'Two']);
        rebuiltArtistPage($artist);

        get($artist->pageRoute())->assertNotFound();

        publicArtistRanking($artist, ['One', 'Two']);
        rebuiltArtistPage($artist);

        get($artist->pageRoute())->assertOk();
    });

    it('follows a raised threshold without a rebuild', function () {
        $artist = artistWithPublishedPage();

        get($artist->pageRoute())->assertOk();

        ApplicationDashboard::query()->firstOrFail()->update(['min_artist_page_rankings' => 10]);

        get($artist->pageRoute())->assertNotFound();
    });

    it('is not found for an artist without a page', function (Closure $artist) {
        get($artist()->pageRoute())->assertNotFound();
    })->with([
        'unknown' => [fn () => Artist::factory()->makeOne(['artist_id' => str_repeat('a', 22), 'artist_name' => 'Nobody'])],
        'podcast' => [function () {
            $artist = artistWithPublishedPage();
            $artist->update(['is_podcast' => true]);

            return $artist;
        }],
        'deleted' => [function () {
            $artist = artistWithPublishedPage();
            $artist->delete();

            return $artist;
        }],
    ]);
});

describe('the address', function () {
    it('moves a missing or stale slug to the canonical address', function (string $slug) {
        $artist = artistWithPublishedPage();

        get(route('artist', array_filter(['spotifyId' => $artist->artist_id, 'slug' => $slug])))
            ->assertMovedPermanently()
            ->assertRedirect($artist->pageRoute());
    })->with(['missing' => '', 'stale' => 'an-old-name']);

    it('serves a name with no slug at the bare address', function () {
        $artist = artistWithPublishedPage('아이유');

        expect($artist->slug())->toBe('');

        get($artist->pageRoute())->assertOk();
    });
});

describe('what the page shows', function () {
    it('lists the tracks in community order', function () {
        $artist = artistWithPublishedPage();
        $page = $artist->page;

        $tracks = Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()])
            ->instance()
            ->tracks;

        expect($tracks->pluck('id')->all())
            ->toBe(ArtistTrackScore::query()->where('artist_page_id', $page->getKey())->orderBy('position')->pluck('id')->all());
    });

    it('draws one card per stored insight', function () {
        config()->set('artist-pages.insights.trending.min_rankings', 1);
        $artist = artistWithPublishedPage();
        $types = collect($artist->page->insights)->pluck('type');

        expect($types)->not->toBeEmpty();

        $component = Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()]);

        $types->each(fn (string $type) => $component->assertSeeHtml('wire:key="insight-'.$type.'"'));
    });

    it('draws no insights when the rankings support none', function () {
        config()->set('artist-pages.insights.trending.min_rankings', 100);
        $artist = artistWithPublishedPage();

        expect($artist->page->insights)->toBe([]);

        Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()])
            ->assertDontSeeHtml('wire:key="insight-');
    });

    it('feeds the top 10 chart from the most top 10 finishes', function () {
        $artist = artistWithPublishedPage(titles: expectedSongTitles(config('artist-pages.top_ten_min_songs')));

        $component = Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()]);
        $finishes = collect($component->instance()->topTenFinishes)->pluck('finishes');

        expect($finishes)->not->toBeEmpty()
            ->and($finishes->count())->toBeLessThanOrEqual(config('artist-pages.page.top_ten_chart'))
            ->and($finishes->all())->toBe($finishes->sortDesc()->values()->all());

        $component->assertSeeHtml('wire:key="chart-top-ten"');
    });

    it('leaves out the top 10 chart when no ranking is long enough', function () {
        $artist = artistWithPublishedPage();

        Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()])
            ->assertDontSeeHtml('wire:key="chart-top-ten"')
            ->assertSeeHtml('wire:key="chart-monthly"');
    });

    it('sends the call to action to ranking setup with the artist chosen', function () {
        $artist = artistWithPublishedPage();

        Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()])
            ->assertSee(route('rankings.create', ['type' => 'artist', 'artist' => $artist->artist_id]));
    });

    it('runs the same number of queries however long the track list is', function () {
        $short = artistWithPublishedPage('Short', expectedSongTitles(5));
        $long = artistWithPublishedPage('Long', expectedSongTitles(40));

        $render = fn (Artist $artist) => fn () => get($artist->pageRoute())->assertOk();

        expect(queriesRunBy($render($long)))->toBe(queriesRunBy($render($short)));
    });
});

describe('the people behind the page', function () {
    it('lists everyone with a public ranking, tier list or review of the artist', function () {
        $artist = artistWithPublishedPage();
        $rankers = Ranking::query()->forArtistPage($artist)->pluck('user_id');
        $tierlist = publicCompletedTierlist(['source_type' => $artist->getMorphClass(), 'source_id' => $artist->getKey()]);
        $review = publicPublishedReview(['subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey()]);
        $hidden = publicCompletedTierlist(['source_type' => $artist->getMorphClass(), 'source_id' => $artist->getKey(), 'is_public' => false]);
        $elsewhere = publicCompletedRanking(Artist::factory()->createOne());

        expect(artistShowContributors($artist))
            ->toEqualCanonicalizing($rankers->push($tierlist->user_id, $review->user_id)->unique()->values()->all())
            ->not->toContain($hidden->user_id)
            ->not->toContain($elsewhere->user_id);
    });

    it('counts someone with several records once', function () {
        $artist = artistWithPublishedPage();
        $ranker = Ranking::query()->forArtistPage($artist)->first()->user;
        publicPublishedReview(['user_id' => $ranker->getKey(), 'subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey()]);

        expect(collect(artistShowContributors($artist))->countBy()->max())->toBe(1);
    });

    it('shows at most the configured number of people', function () {
        config()->set('artist-pages.page.contributors_shown', 2);

        $artist = artistWithPublishedPage();
        collect(range(1, 3))->each(fn () => publicArtistRanking($artist, ['One', 'Two']));

        expect(artistShowContributors($artist))->toHaveCount(2);
    });

    it('links each avatar to that person\'s profile', function () {
        $artist = artistWithPublishedPage();
        $ranker = Ranking::query()->forArtistPage($artist)->first()->user;

        get($artist->pageRoute())
            ->assertOk()
            ->assertSee('data-artist-contributors', escape: false)
            ->assertSee('wire:key="contributor-'.$ranker->getKey().'"', escape: false)
            ->assertSee('href="'.route('profile', ['id' => $ranker->spotify_id]).'"', escape: false);
    });
});

describe('how the order works', function () {
    it('explains the community order from the track list header', function () {
        $artist = artistWithPublishedPage();

        Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()])
            ->assertSeeHtml('data-artist-methodology')
            ->assertDontSeeHtml('<details');
    });
});

describe('rankings over time', function () {
    it('starts every interval on a quarter and keeps every ranking', function () {
        $artist = artistWithPublishedPage();
        $months = collect(range(35, 0))->map(fn (int $back) => [
            'date' => now()->startOfMonth()->setMonth(2)->subMonthsNoOverflow($back)->toDateString(),
            'rankings' => $back % 4,
        ]);
        $artist->page->update(['monthly_rankings' => $months->all()]);
        $kept = $months->skipUntil(fn (array $point) => Carbon::parse($point['date'])->month % 3 === 1);

        $series = Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()])
            ->instance()
            ->rankingsOverTime;

        expect(array_keys($series))->toBe(array_column(RankingsInterval::cases(), 'value'))
            ->and(collect($series[RankingsInterval::MONTH->value])->nth(3)->map(fn (array $point) => Carbon::parse($point['heading'])->month % 3)->unique()->all())->toBe([1])
            ->and($series[RankingsInterval::QUARTER->value])->toHaveCount((int) ceil($kept->count() / 3))
            ->and(collect($series[RankingsInterval::YEAR->value])->pluck('label')->all())->toBe($kept->map(fn (array $point) => substr($point['date'], 0, 4))->unique()->values()->all());

        foreach ($series as $points) {
            expect(collect($points)->sum('rankings'))->toBe($kept->sum('rankings'));
        }
    });
});

/**
 * @return list<int>
 */
function artistShowContributors(Artist $artist): array
{
    return Livewire::test(ArtistShow::class, ['spotifyId' => $artist->artist_id, 'slug' => $artist->slug()])
        ->instance()
        ->contributors
        ->modelKeys();
}
