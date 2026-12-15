<?php

namespace App\Actions\Artists;

use App\Models\Ranking;
use App\Models\Song;
use Illuminate\Support\Collection;

final class MeasureRankingAgreement
{
    /**
     * Finds the ranking closest to the community order and how closely rankings follow it on average.
     *
     * @param  Collection<int, Ranking>  $rankings  each with its songs loaded in ranked order
     * @param  Collection<int, array{track_key: string, position: int}>  $scores
     * @return array{typical_ranking_id: ?int, agreement: ?float}
     */
    public function handle(Collection $rankings, Collection $scores): array
    {
        $communityPositions = $scores->pluck('position', 'track_key');

        $correlations = $rankings
            ->mapWithKeys(fn (Ranking $ranking) => [$ranking->getKey() => $this->correlation($ranking, $communityPositions)])
            ->reject(fn (?float $correlation) => is_null($correlation));

        if ($correlations->isEmpty()) {
            return ['typical_ranking_id' => null, 'agreement' => null];
        }

        return [
            'typical_ranking_id' => $correlations->sortDesc()->keys()->first(),
            'agreement' => round($correlations->avg(), 4),
        ];
    }

    /**
     * @param  Collection<string, int>  $communityPositions
     */
    private function correlation(Ranking $ranking, Collection $communityPositions): ?float
    {
        $shared = $ranking->songs
            ->map(fn (Song $song) => $song->trackKey())
            ->unique()
            ->filter(fn (string $trackKey) => $communityPositions->has($trackKey))
            ->values();

        $count = $shared->count();

        if ($count < 3) {
            return null;
        }

        $communityOrder = $shared
            ->sortBy(fn (string $trackKey) => $communityPositions->get($trackKey))
            ->values()
            ->flip();

        $squaredDifferences = $shared
            ->map(fn (string $trackKey, int $index) => ($index - $communityOrder->get($trackKey)) ** 2)
            ->sum();

        /* Spearman's rho over the shared songs: d is how far each one moved between this ranking and the
           community order, and 1 - 6Σd² / n(n² - 1) gives 1 for the same order and -1 for the reverse.
           It needs three songs, since with one the formula divides by zero and two can only give 1 or -1. */
        return 1 - (6 * $squaredDifferences) / ($count * ($count ** 2 - 1));
    }
}
