<?php

use App\Livewire\Pricing;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\get;

describe('pricing page', function () {
    it('is open to guests and sends them to sign in before checkout', function () {
        get(route('pricing'))
            ->assertOk()
            ->assertSeeLivewire(Pricing::class)
            ->assertSee(route('spotify.login', ['to' => 'billing']), false);
    });

    it('offers a free account the checkout', function () {
        Livewire::actingAs(User::factory()->createOne())
            ->test(Pricing::class)
            ->assertSee(route('billing.checkout'), false)
            ->assertDontSee('href="'.route('billing').'"', false);
    });

    it('points a Pro account at its billing page instead of checkout', function () {
        Livewire::actingAs(proUser())
            ->test(Pricing::class)
            ->assertSee('href="'.route('billing').'"', false)
            ->assertDontSee(route('billing.checkout'), false);
    });

    it('is linked from the footer', function () {
        get(route('about'))->assertSee('href="'.route('pricing').'"', false);
    });
});
