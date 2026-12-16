<?php

namespace App\Livewire\Artists;

use App\Enums\Artists\ArtistShelf;
use App\Models\ArtistPage;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Shelf extends Component
{
    #[Locked]
    public ArtistShelf $shelf;

    #[Locked]
    public bool $first = false;

    public int $limit;

    public function mount(ArtistShelf $shelf, bool $first = false): void
    {
        $this->shelf = $shelf;
        $this->first = $first;
        $this->limit = config('artist-pages.directory.shelf_per_page');
    }

    /**
     * @return Collection<int, ArtistPage>
     */
    #[Computed]
    public function pages(): Collection
    {
        return ArtistPage::query()->forArtistShelf($this->shelf)->limit($this->limit)->get();
    }

    #[Computed]
    public function canLoadMore(): bool
    {
        return $this->pages->count() === $this->limit && $this->limit < config('artist-pages.directory.shelf_cap');
    }

    public function loadMore(): void
    {
        $this->limit = min($this->limit + config('artist-pages.directory.shelf_per_page'), config('artist-pages.directory.shelf_cap'));
    }

    public function render()
    {
        return view('livewire.artists.shelf');
    }
}
