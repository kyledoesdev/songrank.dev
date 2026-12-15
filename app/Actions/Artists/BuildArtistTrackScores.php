<?php

namespace App\Actions\Artists;

use App\Models\Ranking;
use App\Models\Song;
use Illuminate\Support\Collection;

final class BuildArtistTrackScores
{
    /**
     * Scores each song by its mean placement across the rankings, a Borda count normalized by list length.
     *
     * @param  Collection<int, Ranking>  $rankings  each with its songs loaded in ranked order
     * @return Collection<int, array{track_key: string, title: string, spotify_song_id: string, cover: ?string, position: int, score: float, mean_percentile: float, spread: float, appearances: int, top_ten_count: int, top_ten_eligible: int, bottom_ten_count: int, first_count: int}>
     */
    public function handle(Collection $rankings): Collection
    {
        $minAppearances = max(
            config('artist-pages.min_appearances'),
            (int) ceil(config('artist-pages.min_appearance_share') * $rankings->count()),
        );

        return $rankings
            ->flatMap(fn (Ranking $ranking) => $this->placements($ranking))
            ->groupBy('track_key')
            ->filter(fn (Collection $placements) => $placements->count() >= $minAppearances)
            ->map(fn (Collection $placements, string $trackKey) => $this->score($trackKey, $placements))
            ->sortBy([['score', 'desc'], ['appearances', 'desc'], ['title', 'asc']])
            ->values()
            ->map(fn (array $track, int $index) => [...$track, 'position' => $index + 1]);
    }

    /**
     * Where each song in the ranking landed, from 1 for first to 0 for last.
     *
     * @return Collection<int, array{track_key: string, title: string, spotify_song_id: string, cover: ?string, percentile: float, is_first: bool, counts_ends: bool, in_top_ten: bool, in_bottom_ten: bool}>
     */
    private function placements(Ranking $ranking): Collection
    {
        $songs = $ranking->songs->unique(fn (Song $song) => $song->trackKey())->values();
        $count = $songs->count();
        $countsEnds = $count >= config('artist-pages.top_ten_min_songs');

        return $songs->map(fn (Song $song, int $index) => [
            'track_key' => $song->trackKey(),
            'title' => $song->cleanTitle(),
            'spotify_song_id' => $song->spotify_song_id,
            'cover' => $song->cover,
            'percentile' => ($count - 1 - $index) / ($count - 1),
            'is_first' => $index === 0,
            'counts_ends' => $countsEnds,
            'in_top_ten' => $countsEnds && $index < 10,
            'in_bottom_ten' => $countsEnds && $index >= $count - 10,
        ]);
    }

    /**
     * @param  Collection<int, array{percentile: float}>  $placements
     * @return array<string, mixed>
     */
    private function score(string $trackKey, Collection $placements): array
    {
        $percentiles = $placements->pluck('percentile');
        $appearances = $percentiles->count();
        $mean = $percentiles->avg();
        $weight = config('artist-pages.shrinkage_weight');

        return [
            'track_key' => $trackKey,
            'title' => $this->mostCommon($placements, 'title'),
            'spotify_song_id' => $this->mostCommon($placements, 'spotify_song_id'),
            'cover' => $this->mostCommon($placements, 'cover'),
            /* The weight adds that many phantom placements at 0.5, so a song few people ranked stays near the middle. */
            'score' => round(($appearances * $mean + $weight * 0.5) / ($appearances + $weight), 4),
            'mean_percentile' => round($mean, 4),
            'spread' => round(sqrt($percentiles->map(fn (float $percentile) => ($percentile - $mean) ** 2)->avg()), 4),
            'appearances' => $appearances,
            'top_ten_count' => $placements->where('in_top_ten', true)->count(),
            'top_ten_eligible' => $placements->where('counts_ends', true)->count(),
            'bottom_ten_count' => $placements->where('in_bottom_ten', true)->count(),
            'first_count' => $placements->where('is_first', true)->count(),
        ];
    }

    /**
     * The value most rankings share, with ties going to the newest ranking.
     */
    private function mostCommon(Collection $placements, string $field): ?string
    {
        $value = $placements->pluck($field)->filter(fn (?string $value) => filled($value))->countBy()->sortDesc()->keys()->first();

        return ! is_null($value) ? (string) $value : null;
    }
}
