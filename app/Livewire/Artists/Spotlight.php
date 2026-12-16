<?php

namespace App\Livewire\Artists;

use App\Actions\Artists\SetArtistsSpotlightHidden;
use App\Models\ArtistPage;
use App\Models\ArtistTrackScore;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Spotlight extends Component
{
    public bool $hidden = false;

    public function mount(): void
    {
        $this->hidden = Auth::user()?->hidesArtistsSpotlight() ?? false;
    }

    #[Computed]
    public function page(): ?ArtistPage
    {
        return ArtistPage::query()->forArtistsSpotlight();
    }

    /**
     * @return Collection<int, ArtistTrackScore>
     */
    #[Computed]
    public function topTracks(): Collection
    {
        return ! is_null($this->page)
            ? ArtistTrackScore::query()->forArtistPage($this->page)->limit(config('artist-pages.directory.spotlight_tracks'))->get()
            : collect();
    }

    public function hide(): void
    {
        abort_unless(Auth::check(), 403);

        (new SetArtistsSpotlightHidden)->handle(Auth::user(), true);

        $this->hidden = true;
    }

    public function show(): void
    {
        abort_unless(Auth::check(), 403);

        (new SetArtistsSpotlightHidden)->handle(Auth::user(), false);

        $this->hidden = false;
    }

    public function render()
    {
        return view('livewire.artists.spotlight');
    }
}
