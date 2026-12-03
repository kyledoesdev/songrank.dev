<?php

namespace App\QueryBuilders;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class SearchedEntityQueryBuilder extends Builder
{
    /**
     * The artists picked most between two dates, whatever they were picked for.
     */
    public function forMostSearchedArtistsWidget(CarbonInterface $start, CarbonInterface $end): static
    {
        $picks = fn (Builder $query) => $query->whereBetween('created_at', [$start, $end]);

        return $this
            ->where('entity_type', 'artist')
            ->whereHas('picks', $picks)
            ->withCount(['picks' => $picks])
            ->orderByDesc('picks_count')
            ->orderBy('name');
    }
}
