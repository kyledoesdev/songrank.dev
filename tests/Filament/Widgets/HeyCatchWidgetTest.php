<?php

use App\Filament\Resources\ApplicationDashboards\Pages\ManageApplicationDashboards;
use App\Filament\Widgets\HeyCatchWidget;
use App\Models\ApplicationDashboard;
use Livewire\Livewire;

describe('HeyCatch widget', function () {
    test('sits above the table on the app settings page', function () {
        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->assertSeeLivewire(HeyCatchWidget::class);
    });

    test('shows the saved switch', function () {
        ApplicationDashboard::query()->first()->update(['heycatch_enabled' => false]);

        Livewire::actingAs(kyle())
            ->test(HeyCatchWidget::class)
            ->assertSet('data.enabled', false);
    });

    test('switching it off saves the setting and clears the cached one', function () {
        expect(ApplicationDashboard::heycatchEnabled())->toBeTrue();

        Livewire::actingAs(kyle())
            ->test(HeyCatchWidget::class)
            ->set('data.enabled', false)
            ->assertNotified();

        expect(ApplicationDashboard::query()->value('heycatch_enabled'))->toBeFalse()
            ->and(ApplicationDashboard::heycatchEnabled())->toBeFalse();
    });

    test('switching it back on does the same', function () {
        ApplicationDashboard::query()->first()->update(['heycatch_enabled' => false]);

        Livewire::actingAs(kyle())
            ->test(HeyCatchWidget::class)
            ->set('data.enabled', true);

        expect(ApplicationDashboard::heycatchEnabled())->toBeTrue();
    });
});
