<?php

namespace App\Observers;

use App\Actions\Artists\MarkArtistPagesStale;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\Tierlist;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ArtistPageObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * The columns that decide whether a ranking, tier list or review counts toward an artist page.
     */
    private const array COUNTED_BY = ['is_ranked', 'is_complete', 'is_published', 'is_public'];

    public function saved(Ranking|Tierlist|Review $record): void
    {
        if ($record->wasRecentlyCreated || $record->wasChanged(self::COUNTED_BY)) {
            (new MarkArtistPagesStale)->handle($record->artistPageIds());
        }
    }

    public function deleted(Ranking|Tierlist|Review $record): void
    {
        (new MarkArtistPagesStale)->handle($record->artistPageIds());
    }

    public function restored(Ranking|Tierlist|Review $record): void
    {
        (new MarkArtistPagesStale)->handle($record->artistPageIds());
    }
}
