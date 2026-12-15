<?php

use App\Filament\Resources\Rankings\Pages\ListRankings;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(fn () => actingAs(kyle()));

describe('ordering', function () {
    it('lists the newest rankings first', function () {
        $older = publicCompletedRanking(attributes: ['created_at' => now()->subWeek()]);
        $newer = publicCompletedRanking(attributes: ['created_at' => now()]);
        $oldest = publicCompletedRanking(attributes: ['created_at' => now()->subMonth()]);

        Livewire::test(ListRankings::class)
            ->assertCanSeeTableRecords([$newer, $older, $oldest], inOrder: true);
    });

    it('can still be sorted another way', function () {
        $older = publicCompletedRanking(attributes: ['created_at' => now()->subWeek()]);
        $newer = publicCompletedRanking(attributes: ['created_at' => now()]);

        Livewire::test(ListRankings::class)
            ->sortTable('created_at', 'asc')
            ->assertCanSeeTableRecords([$older, $newer], inOrder: true);
    });
});
