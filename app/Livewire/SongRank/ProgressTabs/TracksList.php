<?php

namespace App\Livewire\SongRank\ProgressTabs;

use App\Models\Ranking;
use Livewire\Attributes\On;
use Livewire\Component;

class TracksList extends Component
{
    public Ranking $ranking;

    #[On('in-progress-song-removed')]
    public function refreshSongs(): void
    {
        $this->ranking->load('songs', 'songs.artist');
    }

    public function render()
    {
        return view('livewire.song-rank.progress-tabs.tracks-list', [
            'songs' => $this->ranking->songs->sortBy('title'),
            'ranking' => $this->ranking,
            'canRemoveSongs' => $this->ranking->songs->count() > Ranking::MIN_SONGS,
        ]);
    }
}
