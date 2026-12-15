<?php

namespace App\QueryBuilders;

use App\Enums\RankingType;
use Illuminate\Database\Eloquent\Builder;

class ArtistQueryBuilder extends Builder
{
    /**
     * The name of an artist we hold a picture for, for search placeholders.
     */
    public function randomName(): ?string
    {
        return $this->newQuery()
            ->whereNotNull('artist_img')
            ->inRandomOrder()
            ->first()?->artist_name;
    }

    /**
     * Artists anything public and finished is about: what an artist page is built from.
     */
    public function withCommunityRecords(): static
    {
        $public = fn (Builder $query) => $query->public()->completed();

        return $this->newQuery()
            ->where('is_podcast', false)
            ->where(fn (Builder $query) => $query
                ->whereHas('rankings', $public)
                ->orWhereHas('tierlists', $public)
                ->orWhereHas('tierlistItems.tierlist', $public)
                ->orWhereHas('reviews', $public)
                ->orWhereHas('albums.reviews', $public)
                ->orWhereHas('tracks.reviews', $public));
    }

    public function topArtists(int $limit = 10): static
    {
        return $this->newQuery()
            ->selectRaw('
                count(rankings.source_id) as artist_rankings_count,
                artists.id,
                artists.artist_id,
                artists.artist_name,
                artists.artist_img
            ')
            ->join('rankings', function ($join) {
                $join->on('rankings.source_id', '=', 'artists.id')
                    ->where('rankings.type', RankingType::ARTIST->value)
                    ->whereNull('rankings.deleted_at')
                    ->where('rankings.is_ranked', true)
                    ->where('rankings.is_public', true);
            })
            ->whereNotNull('artists.artist_img')
            ->groupBy('rankings.source_id')
            ->orderBy('artist_rankings_count', 'desc')
            ->orderBy('artists.artist_name', 'asc')
            ->limit($limit);
    }

    public function topReviewed(int $limit = 10): static
    {
        return $this->newQuery()
            ->whereHas('reviews', fn (Builder $query) => $query->public()->published())
            ->withCount(['reviews' => fn (Builder $query) => $query->public()->published()])
            ->orderByDesc('reviews_count')
            ->orderBy('artist_name')
            ->limit($limit);
    }
}
