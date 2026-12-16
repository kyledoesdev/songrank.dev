<?php

namespace App\Livewire\Artists;

use App\Enums\Artists\ArtistDirectorySort;
use App\Livewire\Concerns\HasInfiniteFeed;
use App\Models\ArtistPage;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class AllArtists extends Component
{
    use HasInfiniteFeed;

    #[Url(nullable: true)]
    public ?ArtistDirectorySort $sort = null;

    public function mount(): void
    {
        if (! in_array($this->sort, ArtistDirectorySort::chips(), true)) {
            $this->sort = ArtistDirectorySort::MOST_RANKED;
        }
    }

    /**
     * `$search` is declared by HasInfiniteFeed, so it joins the address here rather than through #[Url].
     */
    protected function queryString(): array
    {
        return ['search' => ['as' => 'q', 'except' => '']];
    }

    public function setSort(string $sort): void
    {
        $chosen = ArtistDirectorySort::tryFrom($sort);

        $this->sort = in_array($chosen, ArtistDirectorySort::chips(), true) ? $chosen : ArtistDirectorySort::MOST_RANKED;
        $this->perPage = 12;
    }

    /**
     * Pages even while searching, unlike Explore, so a one letter search cannot paint every poster at once.
     *
     * @return Collection<int, ArtistPage>
     */
    #[Computed]
    public function pages(): Collection
    {
        return ArtistPage::query()
            ->forArtistsDirectory($this->sort, $this->search)
            ->limit($this->perPage)
            ->get();
    }

    #[Computed]
    public function total(): int
    {
        return ArtistPage::query()->forArtistsDirectory(ArtistDirectorySort::MOST_RANKED)->count();
    }

    protected function feedItems(): Collection
    {
        return $this->pages;
    }

    public function render()
    {
        return view('livewire.artists.all-artists');
    }
}
