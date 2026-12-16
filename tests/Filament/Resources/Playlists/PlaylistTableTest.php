<?php

use App\Filament\Resources\Playlists\Pages\ManagePlaylists;
use App\Models\Playlist;
use Filament\Tables\Columns\Column;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(fn () => actingAs(kyle()));

describe('playlist table', function () {
    it('opens the playlist on Spotify in a new tab from its cover', function () {
        $playlist = Playlist::factory()->createOne();

        Livewire::test(ManagePlaylists::class)
            ->assertTableColumnExists(
                'cover',
                fn (Column $column): bool => $column->getUrl() === $playlist->spotifyUrl() && $column->shouldOpenUrlInNewTab(),
                $playlist,
            );
    });

    it('leaves the Spotify ID out of the table', function () {
        Livewire::test(ManagePlaylists::class)
            ->assertTableColumnExists('name')
            ->assertTableColumnDoesNotExist('playlist_id');
    });

    it('lists the newest playlists first', function () {
        $older = Playlist::factory()->createOne(['created_at' => now()->subWeek()]);
        $newer = Playlist::factory()->createOne(['created_at' => now()]);
        $oldest = Playlist::factory()->createOne(['created_at' => now()->subMonth()]);

        Livewire::test(ManagePlaylists::class)
            ->assertCanSeeTableRecords([$newer, $older, $oldest], inOrder: true);
    });
});
