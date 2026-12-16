<?php

namespace App\Livewire\Artists;

use App\Enums\Artists\ArtistsTab;
use App\Seo\ArtistsDirectoryPage;
use Livewire\Attributes\Url;
use Livewire\Component;

class Directory extends Component
{
    #[Url(nullable: true)]
    public ?ArtistsTab $tab = null;

    public function mount(): void
    {
        $this->tab ??= ArtistsTab::DISCOVER;

        (new ArtistsDirectoryPage)->handle();
    }

    public function render()
    {
        return view('livewire.artists.directory');
    }
}
