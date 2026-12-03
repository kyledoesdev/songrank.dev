<?php

namespace App\QueryBuilders;

use App\Enums\CrateEntityType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class SearchedEntityQueryBuilder extends Builder
{
    /**
     * What people picked most while setting up one kind of record, counting only
     * picks since `$since` when it is given.
     */
    public function forMostSearchedWidget(CrateEntityType $domain, ?CarbonInterface $since = null): static
    {
        $picks = fn (Builder $query) => $query
            ->where('domain', $domain)
            ->when($since, fn (Builder $query) => $query->where('created_at', '>=', $since));

        return $this
            ->whereHas('picks', $picks)
            ->withCount(['picks' => $picks])
            ->orderByDesc('picks_count')
            ->orderBy('name');
    }

    /**
     * Artists by how many releases a discography load has to walk, biggest first.
     */
    public function forLargestCatalogsWidget(): static
    {
        return $this
            ->where('entity_type', 'artist')
            ->whereNotNull('release_count')
            ->withCount('picks')
            ->orderByDesc('release_count')
            ->orderBy('name');
    }
}
