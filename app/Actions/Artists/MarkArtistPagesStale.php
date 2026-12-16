<?php

namespace App\Actions\Artists;

use App\Models\ArtistPage;
use Illuminate\Support\Collection;

final class MarkArtistPagesStale
{
    /**
     * Flags the artists' pages for `artist-pages:rebuild`, making a row for any artist without one.
     *
     * @param  Collection<int, int>  $artistIds
     */
    public function handle(Collection $artistIds): void
    {
        $rows = $artistIds
            ->filter()
            ->unique()
            ->map(fn (int $artistId) => [
                'artist_id' => $artistId,
                'stale_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->values();

        if ($rows->isEmpty()) {
            return;
        }

        ArtistPage::query()->upsert($rows->all(), ['artist_id'], ['stale_at', 'updated_at']);
    }
}
