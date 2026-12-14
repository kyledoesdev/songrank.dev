<?php

use App\Enums\Billing\ProLicenseStatus;
use App\Notifications\ProPurchaseReceipt;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    fakeStripeInvoices();
});

describe('the HeyCatch purchase event', function () {
    beforeEach(function () {
        config(['heycatch.enabled' => true]);
    });

    it('reports a purchase once, for the buyer, however often Stripe retries', function () {
        Http::fake([config('heycatch.capture_url') => Http::response(['status' => 'Ok'])]);
        $license = pendingLicense();
        $session = completedSession($license->uuid);

        handleStripeEvent('checkout.session.completed', $session);
        handleStripeEvent('checkout.session.completed', $session);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === config('heycatch.capture_url')
            && $request['distinct_id'] === (string) $license->user_id
            && $request['properties']['heycatch_project_key'] === config('heycatch.project_key')
            && $request['properties']['heycatch_custom_user_event'] === true
            && $request['properties']['$set']['plan'] === 'pro');
    });

    it('reports nothing for a session that was never paid', function () {
        Http::fake([config('heycatch.capture_url') => Http::response(['status' => 'Ok'])]);
        $license = pendingLicense();

        handleStripeEvent('checkout.session.completed', [
            ...completedSession($license->uuid),
            'payment_status' => 'unpaid',
        ]);

        Http::assertNothingSent();
    });

    it('still activates the license when HeyCatch is down', function () {
        $attempts = 0;
        Http::fake([config('heycatch.capture_url') => function () use (&$attempts) {
            $attempts++;

            return Http::failedConnection();
        }]);
        $license = pendingLicense();

        handleStripeEvent('checkout.session.completed', completedSession($license->uuid));

        expect($attempts)->toBe(1)
            ->and($license->fresh()->status)->toBe(ProLicenseStatus::ACTIVE);
        Notification::assertSentTo($license->user, ProPurchaseReceipt::class);
    });
});
