<?php

namespace App\Actions\Artists;

use App\Models\Ranking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class CountArtistRankingsByMonth
{
    /**
     * Counts the rankings finished in each recent month, counted in UTC.
     *
     * @param  Collection<int, Ranking>  $rankings
     * @return array{rankings_this_month: int, monthly_rankings: list<array{date: string, rankings: int}>}
     */
    public function handle(Collection $rankings): array
    {
        $thisMonth = now('UTC')->toImmutable()->startOfMonth();

        $counts = $rankings->countBy(fn (Ranking $ranking) => Carbon::parse($ranking->getRawOriginal('completed_at'), 'UTC')->format('Y-m'));

        return [
            'rankings_this_month' => $counts->get($thisMonth->format('Y-m'), 0),
            'monthly_rankings' => collect(range(config('artist-pages.monthly_rankings_months') - 1, 0))
                ->map(fn (int $monthsAgo) => $thisMonth->subMonthsNoOverflow($monthsAgo))
                ->map(fn (CarbonImmutable $month) => [
                    'date' => $month->toDateString(),
                    'rankings' => $counts->get($month->format('Y-m'), 0),
                ])
                ->all(),
        ];
    }
}
