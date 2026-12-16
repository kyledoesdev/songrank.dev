<?php

namespace App\QueryBuilders;

use App\Enums\Artists\ArtistDirectorySort;
use App\Enums\Artists\ArtistShelf;
use App\Models\ApplicationDashboard;
use App\Models\ArtistPage;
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
     * Published pages of artists still on the site, with what a poster card shows.
     */
    public function forArtistsDirectory(ArtistDirectorySort $sort, ?string $search = null): static
    {
        $query = $this->newQuery()
            ->published()
            ->select('artist_pages.*')
            ->join('artists', 'artists.id', '=', 'artist_pages.artist_id')
            ->whereNull('artists.deleted_at')
            ->where('artists.is_podcast', false)
            ->when(filled($search), fn (Builder $query) => $query->where('artists.artist_name', 'LIKE', "%{$search}%"))
            ->with('artist', 'topTrack');

        match ($sort) {
            ArtistDirectorySort::MOST_RANKED => $query->orderByDesc('artist_pages.public_rankings_count'),
            ArtistDirectorySort::RECENTLY_RANKED => $query->whereNotNull('artist_pages.last_ranked_at')->orderByDesc('artist_pages.last_ranked_at'),
            ArtistDirectorySort::MOST_DIVISIVE => $query->comparableAgreement()->orderBy('artist_pages.agreement'),
            ArtistDirectorySort::MOST_AGREED => $query->comparableAgreement()->orderByDesc('artist_pages.agreement'),
            ArtistDirectorySort::A_TO_Z => $query->orderBy('artists.artist_name'),
            ArtistDirectorySort::THIS_MONTH => $query->where('artist_pages.rankings_this_month', '>', 0)->orderByDesc('artist_pages.rankings_this_month'),
        };

        return $query->orderBy('artist_pages.id');
    }

    public function forArtistShelf(ArtistShelf $shelf): static
    {
        return match ($shelf) {
            ArtistShelf::MOST_RANKED => $this->forArtistsDirectory(ArtistDirectorySort::MOST_RANKED),
            ArtistShelf::FRESH => $this->forArtistsDirectory(ArtistDirectorySort::RECENTLY_RANKED)
                ->where('artist_pages.last_ranked_at', '>=', now()->subDays(config('artist-pages.directory.fresh_days'))),
            ArtistShelf::DIVIDED => $this->forArtistsDirectory(ArtistDirectorySort::MOST_DIVISIVE),
        };
    }

    /**
     * The artist ranked most this month, or the most ranked of all time in a quiet month.
     */
    public function forArtistsSpotlight(): ?ArtistPage
    {
        return $this->getModel()->newQuery()->forArtistsDirectory(ArtistDirectorySort::THIS_MONTH)->first()
            ?? $this->getModel()->newQuery()->forArtistsDirectory(ArtistDirectorySort::MOST_RANKED)->first();
    }

    /**
     * Pages with enough rankings for their agreement to say something.
     */
    public function comparableAgreement(): static
    {
        return $this
            ->whereNotNull('artist_pages.agreement')
            ->where('artist_pages.public_rankings_count', '>=', config('artist-pages.directory.agreement_min_rankings'));
    }

    public function forSitemap(): static
    {
        return $this->newQuery()
            ->published()
            ->whereHas('artist')
            ->with('artist:id,artist_id,artist_name')
            ->select('id', 'artist_id', 'built_at');
    }

    /**
     * Pages a record changed under since they were last built.
     */
    public function stale(): static
    {
        return $this->whereNotNull('stale_at');
    }
}
