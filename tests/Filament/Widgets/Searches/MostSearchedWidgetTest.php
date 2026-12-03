<?php

use App\Enums\CrateEntityType;
use App\Filament\Widgets\Searches\Rankings\MostSearchedWidget as MostSearchedForRankingsWidget;
use App\Filament\Widgets\Searches\Reviews\MostSearchedWidget as MostSearchedForReviewsWidget;
use App\Filament\Widgets\Searches\Tierlists\MostSearchedWidget as MostSearchedForTierlistsWidget;
use App\Models\SearchedEntity;
use App\Models\SearchPick;
use Livewire\Livewire;

describe('most searched widgets', function () {
    it('renders for every kind of record', function (string $widget) {
        Livewire::actingAs(kyle())
            ->test($widget)
            ->assertOk();
    })->with([
        MostSearchedForRankingsWidget::class,
        MostSearchedForTierlistsWidget::class,
        MostSearchedForReviewsWidget::class,
    ]);

    it('lists what was picked most first, with its pick count', function () {
        $popular = pickedEntity(CrateEntityType::RANKING, 3);
        $quieter = pickedEntity(CrateEntityType::RANKING, 1);

        Livewire::actingAs(kyle())
            ->test(MostSearchedForRankingsWidget::class)
            ->assertCanSeeTableRecords([$popular, $quieter], inOrder: true)
            ->assertTableColumnStateSet('picks_count', 3, $popular)
            ->assertTableColumnStateSet('picks_count', 1, $quieter);
    });

    it('only counts picks made for its own kind of record', function () {
        $ranked = pickedEntity(CrateEntityType::RANKING, 1);
        $reviewed = pickedEntity(CrateEntityType::REVIEW, 1);

        Livewire::actingAs(kyle())
            ->test(MostSearchedForReviewsWidget::class)
            ->assertCanSeeTableRecords([$reviewed])
            ->assertCanNotSeeTableRecords([$ranked]);
    });

    it('looks at the last thirty days until told otherwise', function () {
        $recent = pickedEntity(CrateEntityType::TIERLIST, 1);
        $older = pickedEntity(CrateEntityType::TIERLIST, 1, now()->subDays(60));

        Livewire::actingAs(kyle())
            ->test(MostSearchedForTierlistsWidget::class)
            ->assertCanSeeTableRecords([$recent])
            ->assertCanNotSeeTableRecords([$older])
            ->filterTable('window', 'all')
            ->assertCanSeeTableRecords([$recent, $older]);
    });

    it('narrows to one type of entity', function () {
        $artist = pickedEntity(CrateEntityType::RANKING, 1);
        $playlist = pickedEntity(CrateEntityType::RANKING, 1, entityType: 'playlist');

        Livewire::actingAs(kyle())
            ->test(MostSearchedForRankingsWidget::class)
            ->filterTable('entity_type', 'playlist')
            ->assertCanSeeTableRecords([$playlist])
            ->assertCanNotSeeTableRecords([$artist]);
    });
});

function pickedEntity(CrateEntityType $domain, int $picks, ?DateTimeInterface $at = null, string $entityType = 'artist'): SearchedEntity
{
    $entity = SearchedEntity::factory()->ofType($entityType)->createOne();

    SearchPick::factory()
        ->count($picks)
        ->forDomain($domain)
        ->for($entity, 'entity')
        ->create(['created_at' => $at ?? now()]);

    return $entity;
}
