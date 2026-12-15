<?php

use App\Filament\Resources\Artists\Pages\ListArtists;
use App\Models\Artist;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Columns\Column;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(fn () => actingAs(kyle()));

describe('artist table', function () {
    it('opens the artist in a new tab from their image', function () {
        $artist = Artist::factory()->createOne();

        Livewire::test(ListArtists::class)
            ->assertTableColumnExists(
                'artist_img',
                fn (Column $column): bool => $column->getUrl() === $artist->spotifyUrl() && $column->shouldOpenUrlInNewTab(),
                $artist,
            );
    });

    it('groups viewing and opening on Spotify into one menu', function () {
        $artist = Artist::factory()->createOne();

        Livewire::test(ListArtists::class)
            ->assertActionVisible(TestAction::make('view')->table($artist))
            ->assertActionHasUrl(TestAction::make('openOnSpotify')->table($artist), $artist->spotifyUrl())
            ->assertActionShouldOpenUrlInNewTab(TestAction::make('openOnSpotify')->table($artist));
    });

    it('lists the newest artists first', function () {
        $older = Artist::factory()->createOne(['created_at' => now()->subWeek()]);
        $newer = Artist::factory()->createOne(['created_at' => now()]);
        $oldest = Artist::factory()->createOne(['created_at' => now()->subMonth()]);

        Livewire::test(ListArtists::class)
            ->assertCanSeeTableRecords([$newer, $older, $oldest], inOrder: true);
    });
});
