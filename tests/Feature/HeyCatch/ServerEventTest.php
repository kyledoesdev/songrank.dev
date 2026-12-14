<?php

use App\Actions\Analytics\SendHeyCatchEvent;
use App\Models\ApplicationDashboard;
use App\Models\User;
use Illuminate\Support\Facades\Http;

describe('server events', function () {
    it('sends nothing unless HeyCatch is switched on', function () {
        Http::fake();
        config(['heycatch.enabled' => false]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertNothingSent();
    });

    it('sends nothing when switched off in the admin dashboard', function () {
        Http::fake();
        config(['heycatch.enabled' => true]);
        ApplicationDashboard::query()->first()->update(['heycatch_enabled' => false]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertNothingSent();
    });

    it('sends nothing without its keys', function () {
        Http::fake();
        config(['heycatch.enabled' => true, 'heycatch.ingest_key' => null]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertNothingSent();
    });

    it('sends a server-tagged business event when switched on', function () {
        Http::fake();
        config(['heycatch.enabled' => true]);

        (new SendHeyCatchEvent)->handle(User::factory()->createOne(), 'pro_purchased');

        Http::assertSent(fn ($request) => $request['api_key'] === config('heycatch.ingest_key')
            && $request['properties']['$lib'] === 'posthog-node'
            && $request['properties']['$groups']['project'] === config('heycatch.project_key'));
    });
});
