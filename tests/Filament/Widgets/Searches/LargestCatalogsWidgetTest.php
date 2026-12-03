<?php

use App\Filament\Widgets\Searches\LargestCatalogsWidget;
use App\Models\SearchedEntity;
use App\Models\SearchPick;
use Livewire\Livewire;

describe('largest catalogs widget', function () {
    it('lists measured artists, biggest catalog first', function () {
        $label = SearchedEntity::factory()->withReleases(4000)->createOne();
        $band = SearchedEntity::factory()->withReleases(30)->createOne();

        Livewire::actingAs(kyle())
            ->test(LargestCatalogsWidget::class)
            ->assertCanSeeTableRecords([$label, $band], inOrder: true);
    });

    it('leaves out anything whose catalog was never measured', function () {
        $measured = SearchedEntity::factory()->withReleases(30)->createOne();
        $unmeasured = SearchedEntity::factory()->createOne();
        $album = SearchedEntity::factory()->ofType('album')->createOne(['release_count' => 12]);

        Livewire::actingAs(kyle())
            ->test(LargestCatalogsWidget::class)
            ->assertCanSeeTableRecords([$measured])
            ->assertCanNotSeeTableRecords([$unmeasured, $album]);
    });

    it('shows how often each artist is picked', function () {
        $label = SearchedEntity::factory()->withReleases(4000)->createOne();
        SearchPick::factory()->count(4)->for($label, 'entity')->create();

        Livewire::actingAs(kyle())
            ->test(LargestCatalogsWidget::class)
            ->assertTableColumnStateSet('picks_count', 4, $label);
    });
});
