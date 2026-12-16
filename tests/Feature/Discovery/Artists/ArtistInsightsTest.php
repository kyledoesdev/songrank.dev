<?php

use App\Actions\Artists\FindArtistInsights;
use App\Enums\Artists\ArtistInsightType;
use App\Models\Artist;
use App\Models\Ranking;
use Illuminate\Support\Collection;

describe('fan favorite', function () {
    it('is the top song most long rankings put in their top ten', function () {
        $rules = config('artist-pages.insights.fan_favorite');
        $eligible = $rules['min_eligible'];
        $favorite = insightTrack(['top_ten_eligible' => $eligible, 'top_ten_count' => (int) ceil($eligible * $rules['min_top_ten_rate'])]);

        expect(insightsFor([insightTrack(), $favorite]))->toContain([ArtistInsightType::FAN_FAVORITE->value, $favorite['track_key']]);
    });

    it('needs enough long rankings to say so', function () {
        $rules = config('artist-pages.insights.fan_favorite');
        $eligible = $rules['min_eligible'] - 1;

        expect(insightTypesFor([insightTrack(['top_ten_eligible' => $eligible, 'top_ten_count' => $eligible])]))
            ->not->toContain(ArtistInsightType::FAN_FAVORITE->value);
    });

    it('needs the song in enough of their top tens', function () {
        $rules = config('artist-pages.insights.fan_favorite');
        $eligible = $rules['min_eligible'] * 10;
        $justUnder = (int) ceil($eligible * $rules['min_top_ten_rate']) - 1;

        expect(insightTypesFor([insightTrack(['top_ten_eligible' => $eligible, 'top_ten_count' => $justUnder])]))
            ->not->toContain(ArtistInsightType::FAN_FAVORITE->value);
    });
});

describe('consensus number one', function () {
    it('is the song ranked first most often', function () {
        $rules = config('artist-pages.insights.consensus_number_one');
        $rankings = (int) floor($rules['min_firsts'] / $rules['min_first_rate']);
        $runnerUp = insightTrack(['first_count' => $rules['min_firsts']]);
        $leader = insightTrack(['first_count' => $rules['min_firsts'] + 1]);

        expect(insightsFor([$runnerUp, $leader], $rankings))->toContain([ArtistInsightType::CONSENSUS_NUMBER_ONE->value, $leader['track_key']]);
    });

    it('needs the song first in enough rankings', function () {
        $rules = config('artist-pages.insights.consensus_number_one');

        expect(insightTypesFor([insightTrack(['first_count' => $rules['min_firsts'] - 1])], $rules['min_firsts']))
            ->not->toContain(ArtistInsightType::CONSENSUS_NUMBER_ONE->value);
    });

    it('needs the song first in a big enough share of them', function () {
        $rules = config('artist-pages.insights.consensus_number_one');
        $tooMany = (int) floor($rules['min_firsts'] / $rules['min_first_rate']) + 1;

        expect(insightTypesFor([insightTrack(['first_count' => $rules['min_firsts']])], $tooMany))
            ->not->toContain(ArtistInsightType::CONSENSUS_NUMBER_ONE->value);
    });
});

describe('most divisive', function () {
    it('is the song spread widest that fans put at both ends', function () {
        $divisive = divisiveTrack(['spread' => 0.45]);

        expect(insightsFor([divisiveTrack(), $divisive]))->toContain([ArtistInsightType::MOST_DIVISIVE->value, $divisive['track_key']]);
    });

    it('needs the placements spread wide enough', function () {
        $spread = config('artist-pages.insights.most_divisive.min_spread') - 0.01;

        expect(insightTypesFor([divisiveTrack(['spread' => $spread])]))->not->toContain(ArtistInsightType::MOST_DIVISIVE->value);
    });

    it('needs the song at the bottom of some lists as well as the top', function () {
        $atOneEnd = config('artist-pages.insights.most_divisive.min_each_end') - 1;

        expect(insightTypesFor([divisiveTrack(['bottom_ten_count' => $atOneEnd])]))->not->toContain(ArtistInsightType::MOST_DIVISIVE->value);
    });
});

describe('deep cut', function () {
    it('is the best loved song most rankers left out', function () {
        $deepCut = deepCutTrack();

        expect(insightsFor([deepCutTrack(['score' => 0.5]), $deepCut], 10))->toContain([ArtistInsightType::DEEP_CUT->value, $deepCut['track_key']]);
    });

    it('is not a song most rankers included', function () {
        $rankings = 10;
        $included = (int) ceil($rankings * config('artist-pages.insights.deep_cut.max_inclusion_rate'));

        expect(insightTypesFor([deepCutTrack(['appearances' => $included])], $rankings))->not->toContain(ArtistInsightType::DEEP_CUT->value);
    });

    it('needs the song loved by those who ranked it', function () {
        $score = config('artist-pages.insights.deep_cut.min_score') - 0.01;

        expect(insightTypesFor([deepCutTrack(['score' => $score])], 10))->not->toContain(ArtistInsightType::DEEP_CUT->value);
    });
});

describe('consensus', function () {
    it('holds when fans mostly rank the songs the same way', function () {
        $rules = config('artist-pages.insights.consensus');

        expect(insightTypesFor([], $rules['min_rankings'], $rules['min_agreement']))->toContain(ArtistInsightType::CONSENSUS->value);
    });

    it('does not hold when they disagree', function () {
        $rules = config('artist-pages.insights.consensus');

        expect(insightTypesFor([], $rules['min_rankings'], $rules['min_agreement'] - 0.01))->not->toContain(ArtistInsightType::CONSENSUS->value);
    });

    it('needs enough rankings to say so', function () {
        $rules = config('artist-pages.insights.consensus');

        expect(insightTypesFor([], $rules['min_rankings'] - 1, 1.0))->not->toContain(ArtistInsightType::CONSENSUS->value);
    });
});

describe('trending', function () {
    it('holds when enough rankings were finished recently', function () {
        $rules = config('artist-pages.insights.trending');
        $artist = Artist::factory()->createOne();

        $rankings = collect(range(1, $rules['min_rankings']))
            ->map(fn () => publicCompletedRanking($artist, ['completed_at' => now()->subDays($rules['days'] - 1)]));

        expect(insightTypesFromRankings($rankings))->toContain(ArtistInsightType::TRENDING->value);
    });

    it('does not count rankings finished before the window', function () {
        $rules = config('artist-pages.insights.trending');
        $artist = Artist::factory()->createOne();

        $rankings = collect(range(1, $rules['min_rankings']))
            ->map(fn (int $number) => publicCompletedRanking($artist, [
                'completed_at' => $number === 1 ? now()->subDays($rules['days'] + 1) : now(),
            ]));

        expect(insightTypesFromRankings($rankings))->not->toContain(ArtistInsightType::TRENDING->value);
    });
});

/**
 * A scored song that clears no insight's bar, for the tests to push past one.
 *
 * @return array<string, mixed>
 */
function insightTrack(array $overrides = []): array
{
    return array_merge([
        'track_key' => sha1(str()->random()),
        'position' => 1,
        'score' => 0.5,
        'mean_percentile' => 0.5,
        'spread' => 0.1,
        'appearances' => 10,
        'top_ten_count' => 0,
        'top_ten_eligible' => 0,
        'bottom_ten_count' => 0,
        'first_count' => 0,
    ], $overrides);
}

function divisiveTrack(array $overrides = []): array
{
    $rules = config('artist-pages.insights.most_divisive');

    return insightTrack(array_merge([
        'appearances' => $rules['min_appearances'],
        'spread' => $rules['min_spread'],
        'top_ten_count' => $rules['min_each_end'],
        'top_ten_eligible' => $rules['min_appearances'],
        'bottom_ten_count' => $rules['min_each_end'],
    ], $overrides));
}

function deepCutTrack(array $overrides = []): array
{
    $rules = config('artist-pages.insights.deep_cut');

    return insightTrack(array_merge([
        'appearances' => $rules['min_appearances'],
        'score' => $rules['min_score'],
    ], $overrides));
}

/**
 * Each insight found for these songs as a [type, track key] pair.
 *
 * @param  list<array<string, mixed>>  $tracks
 * @return list<array{0: string, 1: ?string}>
 */
function insightsFor(array $tracks, int $rankings = 10, ?float $agreement = null): array
{
    return collect((new FindArtistInsights)->handle(collect($tracks), rankingStandIns($rankings), $agreement))
        ->map(fn (array $insight) => [$insight['type'], $insight['track_key']])
        ->all();
}

/**
 * @param  list<array<string, mixed>>  $tracks
 * @return list<string>
 */
function insightTypesFor(array $tracks, int $rankings = 10, ?float $agreement = null): array
{
    return collect(insightsFor($tracks, $rankings, $agreement))->pluck(0)->all();
}

/**
 * @param  Collection<int, Ranking>  $rankings
 * @return list<string>
 */
function insightTypesFromRankings(Collection $rankings): array
{
    return collect((new FindArtistInsights)->handle(collect(), $rankings, null))->pluck('type')->all();
}

/**
 * Stand-ins for an artist's rankings when only how many there are matters.
 *
 * @return Collection<int, Ranking>
 */
function rankingStandIns(int $count): Collection
{
    return collect(range(1, $count))->map(fn () => (new Ranking)->setRawAttributes(['completed_at' => now()->subYear()->toDateTimeString()], true));
}
