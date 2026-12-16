<?php

use App\Filament\Resources\Albums\Pages\ListAlbums;
use App\Models\Album;
use Filament\Tables\Columns\Column;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(fn () => actingAs(kyle()));

describe('album table', function () {
    it('opens the album on Spotify in a new tab from its cover', function () {
        $album = Album::factory()->createOne();

        Livewire::test(ListAlbums::class)
            ->assertTableColumnExists(
                'cover',
                fn (Column $column): bool => $column->getUrl() === $album->spotifyUrl() && $column->shouldOpenUrlInNewTab(),
                $album,
            );
    });

    it('leaves the Spotify ID out of the table', function () {
        Livewire::test(ListAlbums::class)
            ->assertTableColumnExists('name')
            ->assertTableColumnDoesNotExist('album_id');
    });

    it('lists the newest albums first', function () {
        $older = Album::factory()->createOne(['created_at' => now()->subWeek()]);
        $newer = Album::factory()->createOne(['created_at' => now()]);
        $oldest = Album::factory()->createOne(['created_at' => now()->subMonth()]);

        Livewire::test(ListAlbums::class)
            ->assertCanSeeTableRecords([$newer, $older, $oldest], inOrder: true);
    });
});
