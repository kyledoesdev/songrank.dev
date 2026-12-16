<?php

use App\Filament\Resources\Artists\Pages\ListArtists;
use App\Models\Artist;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Columns\Column;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(fn () => actingAs(kyle()));

describe('artist table', function () {
    it('opens a published artist page in a new tab from the image', function () {
        $artist = artistWithPublishedPage();

        Livewire::test(ListArtists::class)
            ->assertTableColumnExists(
                'artist_img',
                fn (Column $column): bool => $column->getUrl() === $artist->pageRoute() && $column->shouldOpenUrlInNewTab(),
                $artist,
            )
            ->assertActionVisible(TestAction::make('viewPage')->table($artist))
            ->assertActionHasUrl(TestAction::make('viewPage')->table($artist), $artist->pageRoute());
    });

    it('falls back to Spotify for an artist without a published page', function () {
        $artist = Artist::factory()->createOne();

        Livewire::test(ListArtists::class)
            ->assertTableColumnExists(
                'artist_img',
                fn (Column $column): bool => $column->getUrl() === $artist->spotifyUrl() && $column->shouldOpenUrlInNewTab(),
                $artist,
            )
            ->assertActionHidden(TestAction::make('viewPage')->table($artist));
    });

    it('loads every artist page in one query', function () {
        $render = fn () => Livewire::test(ListArtists::class)->html();

        artistWithPublishedPage('First');
        $few = queriesRunBy($render);

        collect(range(1, 5))->each(fn (int $number) => artistWithPublishedPage("Artist {$number}"));

        expect(queriesRunBy($render))->toBe($few);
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
