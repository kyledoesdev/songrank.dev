<?php

namespace App\Actions\Rankings;

use App\Models\Ranking;
use App\Models\RankingSortingState;
use App\Models\Song;
use Illuminate\Support\Facades\DB;

final class RemoveSongFromInProgressRanking
{
    public function handle(Ranking $ranking, Song $song): void
    {
        DB::transaction(function () use ($ranking, $song) {
            $sortingState = $ranking->sortingState()->lockForUpdate()->firstOrFail();

            $sortingState->update([
                'sorting_state' => RankingSortingState::withoutSong($sortingState->sorting_state, $song->getKey()),
                'aprox_comparisons' => RankingSortingState::approximateComparisons($ranking->songs()->count() - 1),
            ]);

            $song->delete();
        });
    }
}
