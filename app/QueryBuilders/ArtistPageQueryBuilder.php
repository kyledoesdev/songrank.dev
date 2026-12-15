<?php

namespace App\QueryBuilders;

use App\Models\ApplicationDashboard;
use Illuminate\Database\Eloquent\Builder;

class ArtistPageQueryBuilder extends Builder
{
    /**
     * Pages with enough public rankings to be shown in full and indexed.
     */
    public function published(): static
    {
        return $this->where('public_rankings_count', '>=', ApplicationDashboard::minArtistPageRankings());
    }

    /**
     * Pages a record changed under since they were last built.
     */
    public function stale(): static
    {
        return $this->whereNotNull('stale_at');
    }
}
