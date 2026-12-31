<?php

use App\Contracts\AnalyticsProvider;
use App\Enums\Billing\ProLicenseStatus;
use App\Models\User;
use App\Notifications\ProPurchaseReceipt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    config(['analytics.enabled' => true]);
});

describe('the browser tags', function () {
    it('identifies a signed-in user by id, display name and plan, never email', function (User $user, string $plan) {
        $tag = analyticsIdentityTag(actingAs($user)->get(route('explore'))->assertOk()->getContent());

        expect($tag)
            ->toContain('content="'.$user->getKey().'"')
            ->toContain('data-name="'.e($user->name).'"')
            ->toContain('data-plan="'.$plan.'"')
            ->toContain('data-signup-date="'.$user->created_at->toDateString().'"')
            ->not->toContain($user->email);
    })->with([
        'free' => [fn () => User::factory()->createOne(), 'free'],
        'pro' => [fn () => proUser(), 'pro'],
    ]);

    it('loads for a guest without identifying anyone', function () {
        get(route('explore'))
            ->assertOk()
            ->assertSee('<meta name="analytics-key" content="'.config('analytics.key').'">', false)
            ->assertDontSee('name="analytics-identity"', false);
    });

    it('loads nothing when it is off or has no key', function (array $settings) {
        config($settings);

        actingAs(User::factory()->createOne())
            ->get(route('explore'))
            ->assertOk()
            ->assertSee('<meta name="csrf-token"', false)
            ->assertDontSee('name="analytics-', false);
    })->with('analytics off');
});

describe('the signup event', function () {
    beforeEach(function () {
        Http::fake();
    });

    it('reports a new account', function () {
        fakeSpotifyLogin(id: 'spotify-abc', email: 'new@example.com');

        get(route('spotify.process_login'));

        $user = User::firstWhere('spotify_id', 'spotify-abc');

        Http::assertSent(fn ($request) => $request->url() === app(AnalyticsProvider::class)->captureUrl()
            && $request['api_key'] === config('analytics.key')
            && $request['event'] === 'signup_completed'
            && $request['distinct_id'] === (string) $user->getKey()
            && $request['properties']['$set'] === ['plan' => 'free', 'name' => $user->name]
            && ! str_contains($request->body(), $user->email));
    });

    it('does not report a returning or restored account', function (bool $deleted) {
        $user = User::factory()->createOne(['spotify_id' => 'spotify-abc']);

        if ($deleted) {
            $user->delete();
        }

        fakeSpotifyLogin(id: 'spotify-abc', email: 'new@example.com');

        get(route('spotify.process_login'))->assertRedirect(route('dashboard'));

        Http::assertNotSent(fn ($request) => $request->url() === app(AnalyticsProvider::class)->captureUrl());
    })->with(['returning' => false, 'restored' => true]);
});

describe('the purchase event', function () {
    beforeEach(function () {
        Notification::fake();
        fakeStripeInvoices();
    });

    it('reports a purchase once, however often Stripe retries', function () {
        Http::fake();
        $license = pendingLicense();
        $session = completedSession($license->uuid);

        handleStripeEvent('checkout.session.completed', $session);
        handleStripeEvent('checkout.session.completed', $session);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['event'] === 'pro_purchased'
            && $request['distinct_id'] === (string) $license->user_id
            && $request['properties']['$set']['plan'] === 'pro');
    });

    it('reports nothing for a session that was never paid', function () {
        Http::fake();
        $license = pendingLicense();

        handleStripeEvent('checkout.session.completed', [
            ...completedSession($license->uuid),
            'payment_status' => 'unpaid',
        ]);

        Http::assertNothingSent();
    });

    it('sends nothing when it is off or has no key', function (array $settings) {
        Http::fake();
        config($settings);
        $license = pendingLicense();

        handleStripeEvent('checkout.session.completed', completedSession($license->uuid));

        Http::assertNothingSent();
        expect($license->fresh()->status)->toBe(ProLicenseStatus::ACTIVE);
    })->with('analytics off');

    it('still activates the license when the provider is down', function () {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            return Http::failedConnection();
        });
        $license = pendingLicense();

        handleStripeEvent('checkout.session.completed', completedSession($license->uuid));

        expect($attempts)->toBe(1)
            ->and($license->fresh()->status)->toBe(ProLicenseStatus::ACTIVE);
        Notification::assertSentTo($license->user, ProPurchaseReceipt::class);
    });
});

dataset('analytics off', [
    'switched off' => [['analytics.enabled' => false]],
    'no key' => [['analytics.key' => null]],
]);

function analyticsIdentityTag(string $html): string
{
    preg_match('/<meta name="analytics-identity"[^>]*>/', $html, $matches);

    return $matches[0] ?? '';
}
