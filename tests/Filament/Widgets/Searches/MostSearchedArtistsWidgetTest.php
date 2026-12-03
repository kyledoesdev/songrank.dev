<?php

use App\Enums\CrateEntityType;
use App\Filament\Widgets\Searches\MostSearchedArtistsWidget;
use App\Models\SearchedEntity;
use App\Models\SearchPick;
use Illuminate\Support\Number;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\travelTo;

describe('most searched artists widget', function () {
    it('renders with each quick filter applied', function (string $filter) {
        Livewire::actingAs(kyle())
            ->test(MostSearchedArtistsWidget::class)
            ->set('filters.filter', $filter)
            ->assertOk();
    })->with(['all', 'day', 'week', 'month', 'year']);

    it('puts the most picked artist first, with its picture and release count on its bar', function () {
        $admin = kyle();
        $popular = pickedArtist(3, releases: 1412);
        $quieter = pickedArtist(1);

        $chart = mostSearchedArtistsChart(Livewire::actingAs($admin)->test(MostSearchedArtistsWidget::class));
        [$popularDetails, $quieterDetails] = $chart['datasets'][0]['details'];

        expect($chart['labels'])->toBe([$popular->name(), $quieter->name()])
            ->and($chart['datasets'][0]['data'])->toBe([3, 1])
            ->and($chart['datasets'][0]['images'])->toBe([$popular->cover(), $quieter->cover()])
            ->and(implode(' ', $popularDetails))->toContain(Number::format(1412))
            ->and($quieterDetails)->toHaveCount(count($popularDetails) - 1);
    });

    it('gathers the artists past the shown bars into one last bar, listed as badges', function () {
        $admin = kyle();
        $artists = collect(range(MostSearchedArtistsWidget::SHOWN + 2, 1))->map(fn (int $picks) => pickedArtist($picks));
        [$nextUp, $last] = $artists->slice(MostSearchedArtistsWidget::SHOWN)->values()->all();

        $chart = mostSearchedArtistsChart(Livewire::actingAs($admin)->test(MostSearchedArtistsWidget::class));
        $dataset = $chart['datasets'][0];

        expect($chart['labels'])->toHaveCount(MostSearchedArtistsWidget::SHOWN + 1)
            ->and(array_slice($chart['labels'], 0, MostSearchedArtistsWidget::SHOWN))->toBe($artists->take(MostSearchedArtistsWidget::SHOWN)->map->name()->all())
            ->and(last($dataset['data']))->toBe($nextUp->picks()->count())
            ->and(last($dataset['images']))->toBeNull()
            ->and(collect(last($dataset['badges']))->pluck('name')->all())->toBe([$nextUp->name(), $last->name()])
            ->and(collect(last($dataset['badges']))->pluck('image')->all())->toBe([$nextUp->cover(), $last->cover()])
            ->and(array_filter(array_slice($dataset['badges'], 0, MostSearchedArtistsWidget::SHOWN)))->toBeEmpty();
    });

    it('adds no last bar when every artist has a bar of their own', function () {
        $admin = kyle();
        collect(range(1, MostSearchedArtistsWidget::SHOWN))->each(fn () => pickedArtist(1));

        $chart = mostSearchedArtistsChart(Livewire::actingAs($admin)->test(MostSearchedArtistsWidget::class));

        expect($chart['labels'])->toHaveCount(MostSearchedArtistsWidget::SHOWN)
            ->and(array_filter($chart['datasets'][0]['badges']))->toBeEmpty();
    });

    it('lists only so many artists in the last bar', function () {
        $admin = kyle();
        collect(range(1, MostSearchedArtistsWidget::SHOWN + MostSearchedArtistsWidget::REST + 1))->each(fn () => pickedArtist(1));

        $chart = mostSearchedArtistsChart(Livewire::actingAs($admin)->test(MostSearchedArtistsWidget::class));

        expect(last($chart['datasets'][0]['badges']))->toHaveCount(MostSearchedArtistsWidget::REST);
    });

    it('counts an artist picked for any kind of record', function () {
        $admin = kyle();
        $artist = SearchedEntity::factory()->createOne();

        foreach (CrateEntityType::cases() as $domain) {
            SearchPick::factory()->for($artist, 'entity')->forDomain($domain)->create();
        }

        $chart = mostSearchedArtistsChart(Livewire::actingAs($admin)->test(MostSearchedArtistsWidget::class));

        expect($chart['datasets'][0]['data'])->toBe([count(CrateEntityType::cases())]);
    });

    it('leaves out albums, tracks, playlists and shows', function () {
        $admin = kyle();
        $artist = pickedArtist(1);

        foreach (['album', 'track', 'playlist', 'show'] as $type) {
            SearchPick::factory()->count(2)->for(SearchedEntity::factory()->ofType($type), 'entity')->create();
        }

        $chart = mostSearchedArtistsChart(Livewire::actingAs($admin)->test(MostSearchedArtistsWidget::class));

        expect($chart['labels'])->toBe([$artist->name()]);
    });

    it('only counts picks inside the chosen window', function () {
        travelTo(now()->setDate(2026, 6, 15));

        $admin = kyle();
        $artist = SearchedEntity::factory()->createOne();
        SearchPick::factory()->for($artist, 'entity')->create();
        SearchPick::factory()->for($artist, 'entity')->create(['created_at' => now()->setDate(2026, 2, 1)]);

        $widget = Livewire::actingAs($admin)->test(MostSearchedArtistsWidget::class);

        expect(mostSearchedArtistsChart($widget->set('filters.filter', 'month'))['datasets'][0]['data'])->toBe([1])
            ->and(mostSearchedArtistsChart($widget->set('filters.filter', 'year'))['datasets'][0]['data'])->toBe([2]);
    });
});

function pickedArtist(int $picks, ?int $releases = null): SearchedEntity
{
    $artist = SearchedEntity::factory()->createOne(['release_count' => $releases]);

    SearchPick::factory()->count($picks)->for($artist, 'entity')->create();

    return $artist;
}

/**
 * @return array{datasets: list<array<string, mixed>>, labels: list<string>}
 */
function mostSearchedArtistsChart(Testable $widget): array
{
    return (fn (): array => $this->getData())->call($widget->instance());
}
