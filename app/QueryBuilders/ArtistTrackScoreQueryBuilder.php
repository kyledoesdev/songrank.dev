<?php

namespace App\QueryBuilders;

use App\Models\ArtistPage;
use Illuminate\Database\Eloquent\Builder;

class ArtistTrackScoreQueryBuilder extends Builder
{
    public function forArtistPage(ArtistPage $page): static
    {
        return $this->newQuery()
            ->where('artist_page_id', $page->getKey())
            ->orderBy('position');
    }
}
