<?php

namespace App\Livewire\Artists;

use App\Enums\Artists\ArtistChartCard;
use App\Models\ArtistPage;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ChartCard extends Component
{
    #[Locked]
    public ArtistChartCard $card;

    public int $limit;

    public function mount(ArtistChartCard $card): void
    {
        $this->card = $card;
        $this->limit = config('artist-pages.directory.card_per_page');
    }

    /**
     * @return Collection<int, ArtistPage>
     */
    #[Computed]
    public function pages(): Collection
    {
        return ArtistPage::query()
            ->forArtistsDirectory($this->card->sort())
            ->limit($this->limit)
            ->get();
    }

    #[Computed]
    public function canLoadMore(): bool
    {
        return $this->pages->count() === $this->limit && $this->limit < config('artist-pages.directory.card_cap');
    }

    public function loadMore(): void
    {
        $this->limit = min($this->limit + config('artist-pages.directory.card_per_page'), config('artist-pages.directory.card_cap'));
    }

    public function render()
    {
        return view('livewire.artists.chart-card');
    }
}
