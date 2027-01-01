<?php

use App\Filament\Widgets\CommentsCreatedWidget;
use App\Filament\Widgets\NewUsersWidget;
use App\Filament\Widgets\RankingsCreatedWidget;
use App\Filament\Widgets\ReviewsCreatedWidget;
use App\Filament\Widgets\TierlistsCreatedWidget;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\travelTo;

describe('trend chart widgets', function () {
    test('renders without error', function (string $widget) {
        Livewire::actingAs(kyle())
            ->test($widget)
            ->assertOk();
    })->with([
        NewUsersWidget::class,
        RankingsCreatedWidget::class,
        CommentsCreatedWidget::class,
        TierlistsCreatedWidget::class,
        ReviewsCreatedWidget::class,
    ]);

    test('renders with each quick filter applied', function (string $filter) {
        Livewire::actingAs(kyle())
            ->test(NewUsersWidget::class)
            ->set('filters.filter', $filter)
            ->assertOk();
    })->with(['all', 'day', 'week', 'month', 'year']);

    test('opens new users on January 2025, leaving out anyone before it', function () {
        travelTo('2025-06-15 12:00:00');

        $admin = kyle();
        $admin->forceFill(['created_at' => '2024-12-15 12:00:00'])->save();
        User::factory()->create(['created_at' => '2025-01-15 12:00:00']);

        [$new] = widgetChartData(Livewire::actingAs($admin)->test(NewUsersWidget::class));

        expect($new)->toBe([1, 0, 0, 0, 0, 0]);
    });

    test('shows new users by month for all time, however far back that goes', function () {
        $admin = kyle();
        $admin->forceFill(['created_at' => now()->startOfMonth()->subMonths(35)])->save();
        User::factory()->count(2)->create();

        [$new] = widgetChartData(Livewire::actingAs($admin)->test(NewUsersWidget::class)->set('filters.filter', 'all'));

        expect($new)->toHaveCount(36)
            ->and($new[0])->toBe(1)
            ->and(end($new))->toBe(2);
    });

    test('builds a dataset for new and deleted users', function () {
        $admin = kyle();
        User::factory()->count(2)->create();
        User::factory()->count(1)->create()->each->delete();

        [$new, $deleted] = widgetChartData(Livewire::actingAs($admin)->test(NewUsersWidget::class));

        expect(array_sum($new))->toBe(3)
            ->and(array_sum($deleted))->toBe(1);
    });
});
