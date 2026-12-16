<?php

namespace App\Livewire\Artists;

use App\Enums\CrateEntityType;
use App\Enums\RankingType;
use App\Enums\ReviewType;
use App\Enums\TierlistType;
use App\Models\ArtistPage;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\Tierlist;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ArtistRecords extends Component
{
    #[Locked]
    public int $artistPageId;

    #[Locked]
    public CrateEntityType $kind;

    public int $limit;

    public function mount(ArtistPage $page, CrateEntityType $kind): void
    {
        $this->artistPageId = $page->getKey();
        $this->kind = $kind;
        $this->limit = config('artist-pages.page.records_per_page');
    }

    #[Computed]
    public function page(): ArtistPage
    {
        return ArtistPage::query()->with('artist')->findOrFail($this->artistPageId);
    }

    #[Computed]
    public function total(): int
    {
        return min(config('artist-pages.page.records_cap'), match ($this->kind) {
            CrateEntityType::RANKING => $this->page->public_rankings_count,
            CrateEntityType::TIERLIST => $this->page->public_tierlists_count,
            CrateEntityType::REVIEW => $this->page->public_reviews_count,
        });
    }

    #[Computed]
    public function records(): Collection
    {
        $artist = $this->page->artist;

        $query = match ($this->kind) {
            CrateEntityType::RANKING => Ranking::query()->forArtistPageRecords($artist, $this->page->typical_ranking_id),
            CrateEntityType::TIERLIST => Tierlist::query()->forArtistPageRecords($artist),
            CrateEntityType::REVIEW => Review::query()->forArtistPageRecords($artist),
        };

        return $query->limit(min($this->limit, $this->total))->get();
    }

    /**
     * Where to start the first one of this kind for the artist, shown when there are none yet.
     */
    #[Computed]
    public function createUrl(): string
    {
        return match ($this->kind) {
            CrateEntityType::RANKING => route('rankings.create', ['type' => RankingType::ARTIST->value, 'artist' => $this->page->artist->artist_id]),
            CrateEntityType::TIERLIST => route('tierlists.create', ['type' => TierlistType::ARTIST->value]),
            CrateEntityType::REVIEW => route('reviews.create', ['type' => ReviewType::ARTIST->value]),
        };
    }

    public function loadMore(): void
    {
        $this->limit = min($this->limit + config('artist-pages.page.records_per_page'), $this->total);
    }

    public function render()
    {
        return view('livewire.artists.artist-records');
    }
}
