<?php

namespace App\Actions\Artists;

use App\Enums\Artists\ArtistInsightType;
use App\Models\Ranking;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class FindArtistInsights
{
    /**
     * Each insight the scores support, by the thresholds in config/artist-pages.php.
     *
     * @param  Collection<int, array<string, mixed>>  $scores  in position order
     * @param  Collection<int, Ranking>  $rankings
     * @return list<array{type: string, track_key: ?string, numbers: array<string, int|float>}>
     */
    public function handle(Collection $scores, Collection $rankings, ?float $agreement): array
    {
        $rankingsCount = $rankings->count();

        return collect([
            $this->fanFavorite($scores),
            $this->consensusNumberOne($scores, $rankingsCount),
            $this->mostDivisive($scores),
            $this->deepCut($scores, $rankingsCount),
            $this->consensus($rankingsCount, $agreement),
            $this->trending($rankings),
        ])->filter()->values()->all();
    }

    /**
     * The highest scored song that most long rankings put in their top 10.
     */
    private function fanFavorite(Collection $scores): ?array
    {
        $rules = config('artist-pages.insights.fan_favorite');

        $track = $scores->first(fn (array $track) => $track['top_ten_eligible'] >= $rules['min_eligible']
            && $rules['min_top_ten_rate'] <= $track['top_ten_count'] / $track['top_ten_eligible']);

        return $track ? $this->aboutTrack(ArtistInsightType::FAN_FAVORITE, $track, [
            'top_ten_count' => $track['top_ten_count'],
            'top_ten_eligible' => $track['top_ten_eligible'],
        ]) : null;
    }

    /**
     * The song ranked first more often than any other, when that happens often.
     */
    private function consensusNumberOne(Collection $scores, int $rankingsCount): ?array
    {
        $rules = config('artist-pages.insights.consensus_number_one');

        $track = $scores
            ->filter(fn (array $track) => $track['first_count'] >= $rules['min_firsts']
                && $rules['min_first_rate'] <= $track['first_count'] / $rankingsCount)
            ->sortByDesc('first_count')
            ->first();

        return $track ? $this->aboutTrack(ArtistInsightType::CONSENSUS_NUMBER_ONE, $track, [
            'first_count' => $track['first_count'],
            'rankings' => $rankingsCount,
        ]) : null;
    }

    /**
     * The song spread widest that fans put at both ends of their lists.
     */
    private function mostDivisive(Collection $scores): ?array
    {
        $rules = config('artist-pages.insights.most_divisive');

        $track = $scores
            ->filter(fn (array $track) => $track['appearances'] >= $rules['min_appearances']
                && $track['spread'] >= $rules['min_spread']
                && $track['top_ten_count'] >= $rules['min_each_end']
                && $track['bottom_ten_count'] >= $rules['min_each_end'])
            ->sortByDesc('spread')
            ->first();

        return $track ? $this->aboutTrack(ArtistInsightType::MOST_DIVISIVE, $track, [
            'top_ten_count' => $track['top_ten_count'],
            'bottom_ten_count' => $track['bottom_ten_count'],
        ]) : null;
    }

    /**
     * The best loved song that most rankers left out of their list.
     */
    private function deepCut(Collection $scores, int $rankingsCount): ?array
    {
        $rules = config('artist-pages.insights.deep_cut');

        $track = $scores->first(fn (array $track) => $rules['max_inclusion_rate'] > $track['appearances'] / $rankingsCount
            && $track['appearances'] >= $rules['min_appearances']
            && $track['score'] >= $rules['min_score']);

        return $track ? $this->aboutTrack(ArtistInsightType::DEEP_CUT, $track, [
            'appearances' => $track['appearances'],
            'rankings' => $rankingsCount,
            'mean_percentile' => $track['mean_percentile'],
        ]) : null;
    }

    private function consensus(int $rankingsCount, ?float $agreement): ?array
    {
        $rules = config('artist-pages.insights.consensus');

        if ($rankingsCount < $rules['min_rankings'] || is_null($agreement) || $agreement < $rules['min_agreement']) {
            return null;
        }

        return $this->aboutArtist(ArtistInsightType::CONSENSUS, [
            'agreement' => $agreement,
            'rankings' => $rankingsCount,
        ]);
    }

    private function trending(Collection $rankings): ?array
    {
        $rules = config('artist-pages.insights.trending');
        $since = now()->subDays($rules['days']);

        $recent = $rankings
            ->filter(fn (Ranking $ranking) => Carbon::parse($ranking->getRawOriginal('completed_at'))->gte($since))
            ->count();

        return $recent >= $rules['min_rankings']
            ? $this->aboutArtist(ArtistInsightType::TRENDING, ['rankings' => $recent, 'days' => $rules['days']])
            : null;
    }

    /**
     * @param  array<string, mixed>  $track
     * @param  array<string, int|float>  $numbers
     * @return array{type: string, track_key: string, numbers: array<string, int|float>}
     */
    private function aboutTrack(ArtistInsightType $type, array $track, array $numbers): array
    {
        return ['type' => $type->value, 'track_key' => $track['track_key'], 'numbers' => $numbers];
    }

    /**
     * @param  array<string, int|float>  $numbers
     * @return array{type: string, track_key: null, numbers: array<string, int|float>}
     */
    private function aboutArtist(ArtistInsightType $type, array $numbers): array
    {
        return ['type' => $type->value, 'track_key' => null, 'numbers' => $numbers];
    }
}
