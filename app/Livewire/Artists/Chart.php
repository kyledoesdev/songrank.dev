<?php

namespace App\Livewire\Artists;

use App\Enums\Artists\ChartPeriod;
use App\Models\ArtistPage;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class Chart extends Component
{
    #[Url(as: 'period', nullable: true)]
    public ?ChartPeriod $period = null;

    public int $limit;

    public function mount(): void
    {
        $this->period ??= ChartPeriod::ALL_TIME;
        $this->limit = config('artist-pages.directory.chart_per_page');
    }

    public function setPeriod(string $period): void
    {
        $this->period = ChartPeriod::tryFrom($period) ?? ChartPeriod::ALL_TIME;
        $this->limit = config('artist-pages.directory.chart_per_page');
    }

    /**
     * @return Collection<int, ArtistPage>
     */
    #[Computed]
    public function pages(): Collection
    {
        return ArtistPage::query()
            ->forArtistsDirectory($this->period->sort())
            ->limit($this->limit)
            ->get();
    }

    #[Computed]
    public function canLoadMore(): bool
    {
        return $this->pages->count() === $this->limit && $this->limit < config('artist-pages.directory.chart_cap');
    }

    /**
     * The row's last few months of rankings, oldest first.
     *
     * @return list<int>
     */
    public function bars(ArtistPage $page): array
    {
        return collect($page->monthly_rankings ?? [])
            ->take(-config('artist-pages.directory.chart_bars'))
            ->pluck('rankings')
            ->values()
            ->all();
    }

    public function loadMore(): void
    {
        $this->limit = min($this->limit + config('artist-pages.directory.chart_per_page'), config('artist-pages.directory.chart_cap'));
    }

    public function render()
    {
        return view('livewire.artists.chart');
    }
}
