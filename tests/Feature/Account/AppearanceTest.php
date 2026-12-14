<?php

use App\Enums\UI\Appearance;
use App\Livewire\Navigation\AppearanceToggle;
use App\Livewire\Navigation\Bar as NavigationBar;
use App\Livewire\Profile\Settings;
use App\Livewire\Welcome\Stats;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

describe('the appearance preference', function () {
    test('starts light', function () {
        $user = User::factory()->createOne();

        expect($user->fresh()->appearance())->toBe(Appearance::LIGHT);
    });

    test('the toggle saves each appearance', function (Appearance $appearance) {
        $user = userWithAppearance($appearance === Appearance::DARK ? Appearance::LIGHT : Appearance::DARK);

        Livewire::actingAs($user)
            ->test(AppearanceToggle::class)
            ->set('appearance', $appearance)
            ->assertDispatched('appearance-updated', appearance: $appearance->value);

        expect($user->fresh()->appearance())->toBe($appearance);
    })->with(Appearance::cases());

    test('the toggle starts on the saved appearance', function () {
        Livewire::actingAs(userWithAppearance(Appearance::DARK))
            ->test(AppearanceToggle::class)
            ->assertSet('appearance', Appearance::DARK);
    });

    test('refuses a value that is not an appearance', function () {
        $user = userWithAppearance(Appearance::DARK);

        expect(fn () => Livewire::actingAs($user)
            ->test(AppearanceToggle::class)
            ->set('appearance', 'sepia'))
            ->toThrow(ValueError::class);

        expect($user->fresh()->appearance())->toBe(Appearance::DARK);
    });

    test('a toggle follows a change made by another one, without saving', function () {
        $user = userWithAppearance(Appearance::LIGHT);

        Livewire::actingAs($user)
            ->test(AppearanceToggle::class)
            ->dispatch('appearance-updated', appearance: Appearance::DARK->value)
            ->assertSet('appearance', Appearance::DARK);

        expect($user->fresh()->appearance())->toBe(Appearance::LIGHT);
    });
});

describe('where the toggle shows', function () {
    test('in the navigation for a signed in user', function () {
        Livewire::actingAs(User::factory()->createOne())
            ->test(NavigationBar::class)
            ->assertSeeLivewire(AppearanceToggle::class);
    });

    test('not in the navigation for a guest', function () {
        Livewire::test(NavigationBar::class)
            ->assertSeeHtml('wire:name="navigation.bar"')
            ->assertDontSeeLivewire(AppearanceToggle::class);
    });

    test('on the settings page', function () {
        Livewire::actingAs(User::factory()->createOne())
            ->test(Settings::class)
            ->assertSeeLivewire(AppearanceToggle::class);
    });
});

describe('the page theme', function () {
    test('follows the saved appearance', function (Appearance $appearance) {
        actingAs(userWithAppearance($appearance));

        get(route('explore'))
            ->assertOk()
            ->assertSee('data-theme="'.$appearance->value.'"', false);
    })->with(Appearance::cases());

    test('is light on the landing page, whatever the saved appearance', function () {
        actingAs(userWithAppearance(Appearance::DARK));

        get(route('explore'))->assertSee('data-theme="'.Appearance::DARK->value.'"', false);

        get(route('welcome'))
            ->assertOk()
            ->assertSee('<html lang="en" data-theme="'.Appearance::LIGHT->value.'"', false)
            ->assertDontSee('<html lang="en" data-theme="'.Appearance::DARK->value.'"', false);
    });

    test('carries a signed-in user\'s appearance into the landing page stats', function () {
        Livewire::test(Stats::class)->assertViewHas('appearance', Appearance::LIGHT);

        Livewire::actingAs(userWithAppearance(Appearance::DARK))
            ->test(Stats::class)
            ->assertViewHas('appearance', Appearance::DARK);
    });

    test('is light for a guest', function () {
        get(route('explore'))
            ->assertOk()
            ->assertSee('data-theme="'.Appearance::LIGHT->value.'"', false)
            ->assertDontSee('data-theme="'.Appearance::DARK->value.'"', false);
    });
});

function userWithAppearance(Appearance $appearance): User
{
    $user = User::factory()->createOne();
    $user->preferences->update(['appearance' => $appearance]);

    return $user->fresh();
}
