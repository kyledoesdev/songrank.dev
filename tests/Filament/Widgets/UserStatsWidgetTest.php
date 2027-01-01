<?php

use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\UserStatsWidget;
use App\Models\User;
use Livewire\Livewire;

describe('user stats widget', function () {
    test('counts total and deleted users', function () {
        $admin = kyle();
        User::factory()->count(2)->create();
        User::factory()->count(4)->create()->each->delete();

        $widget = Livewire::actingAs($admin)->test(UserStatsWidget::class)->assertOk();

        expect(widgetStats($widget))->toBe(['3', '4']);
    });

    test('lists the newest signups first, without deleted users', function () {
        $admin = kyle();
        $admin->forceFill(['created_at' => now()->subYear()])->save();

        $older = User::factory()->createOne(['created_at' => now()->subDays(2)]);
        $newer = User::factory()->createOne(['created_at' => now()->subDay()]);
        $deleted = User::factory()->createOne();
        $deleted->delete();

        $widget = Livewire::actingAs($admin)
            ->test(UserStatsWidget::class)
            ->assertSee(UserResource::getUrl('view', ['record' => $newer]), escape: false)
            ->assertDontSee(UserResource::getUrl('view', ['record' => $deleted]), escape: false);

        expect($widget->instance()->newestSignups()->modelKeys())
            ->toBe([$newer->getKey(), $older->getKey(), $admin->getKey()]);
    });

    test('lists the latest deletions first', function () {
        $admin = kyle();
        [$first, $last] = User::factory()->count(2)->create();

        $last->delete();
        $first->delete();
        $first->forceFill(['deleted_at' => now()->subWeek()])->save();

        $widget = Livewire::actingAs($admin)->test(UserStatsWidget::class);

        expect($widget->instance()->latestDeletions()->modelKeys())->toBe([$last->getKey(), $first->getKey()]);
    });

    test('stops at the newest hundred', function () {
        $admin = kyle();
        User::factory()->count(UserStatsWidget::LISTED + 1)->create();

        $widget = Livewire::actingAs($admin)->test(UserStatsWidget::class);

        expect($widget->instance()->newestSignups())->toHaveCount(UserStatsWidget::LISTED);
    });
});
