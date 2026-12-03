<?php

use App\Enums\CrateEntityType;
use App\Filament\Widgets\Searches\PicksOverTimeWidget;
use App\Models\SearchPick;
use Livewire\Livewire;

describe('picks over time widget', function () {
    it('renders with each quick filter applied', function (string $filter) {
        Livewire::actingAs(kyle())
            ->test(PicksOverTimeWidget::class)
            ->set('filters.filter', $filter)
            ->assertOk();
    })->with(['all', 'day', 'week', 'month', 'year']);

    it('draws one line per kind of record', function () {
        $admin = kyle();
        SearchPick::factory()->count(3)->forDomain(CrateEntityType::RANKING)->create();
        SearchPick::factory()->count(2)->forDomain(CrateEntityType::TIERLIST)->create();
        SearchPick::factory()->count(1)->forDomain(CrateEntityType::REVIEW)->create();

        [$rankings, $tierlists, $reviews] = widgetChartData(Livewire::actingAs($admin)->test(PicksOverTimeWidget::class));

        expect(array_sum($rankings))->toBe(3)
            ->and(array_sum($tierlists))->toBe(2)
            ->and(array_sum($reviews))->toBe(1);
    });
});
