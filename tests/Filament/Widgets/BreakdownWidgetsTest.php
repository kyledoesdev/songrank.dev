<?php

use App\Filament\Widgets\UserGeographyWidget;
use App\Filament\Widgets\UserPlatformWidget;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

describe('user geography', function () {
    test('draws the biggest regions, gathers the rest and lists them all', function () {
        $admin = kyle();
        $regions = UserGeographyWidget::SLICES + 3;

        foreach (range(1, $regions) as $region) {
            User::factory()->count($region === 1 ? 2 : 1)->create(['user_packet' => ['regionName' => "Region {$region}"]]);
        }

        $widget = Livewire::actingAs($admin)
            ->test(UserGeographyWidget::class)
            ->set('filter', 'region');

        [$slices] = widgetChartData($widget);

        expect($slices)->toHaveCount(UserGeographyWidget::SLICES + 1)
            ->and($slices[0])->toBe(2)
            ->and(end($slices))->toBe(3)
            ->and(breakdownRows($widget))->toHaveCount($regions);
    });

    test('has no slice for the rest when every entry fits', function () {
        $admin = kyle();
        User::factory()->create(['user_packet' => ['countryCode' => 'US']]);
        User::factory()->create(['user_packet' => ['countryCode' => 'FR']]);

        $widget = Livewire::actingAs($admin)->test(UserGeographyWidget::class);

        expect(widgetChartData($widget))->toBe([[1, 1]]);
    });

    test('copes with nobody having a location', function () {
        $widget = Livewire::actingAs(kyle())->test(UserGeographyWidget::class)->assertOk();

        expect(breakdownRows($widget))->toBeEmpty();
    });
});

describe('user platforms', function () {
    test('counts iPhones by user agent and both spellings of Chrome OS together', function () {
        $admin = kyle();
        User::query()->update(['user_platform' => null, 'user_agent' => null]);

        User::factory()->count(3)->create(['user_platform' => null, 'user_agent' => 'Mozilla/5.0 (iPhone)']);
        User::factory()->create(['user_platform' => '"Chrome OS"', 'user_agent' => null]);
        User::factory()->create(['user_platform' => '"ChromeOS"', 'user_agent' => null]);

        $widget = Livewire::actingAs($admin)->test(UserPlatformWidget::class);

        expect(widgetChartData($widget))->toBe([[3, 2]]);
    });
});

/**
 * @return list<array<string, string>>
 */
function breakdownRows(Testable $widget): array
{
    return $widget->instance()->getChartAssistiveContent()->getData()['rows']->all();
}
