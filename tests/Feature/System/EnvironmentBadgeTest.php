<?php

use App\Models\ApplicationDashboard;

use function Pest\Laravel\get;

describe('environment badge', function () {
    it('marks every page while running locally', function () {
        app()->detectEnvironment(fn () => 'local');

        get(route('about'))->assertOk()->assertSee('data-environment-badge', escape: false);
    });

    it('never shows anywhere else', function (string $environment) {
        app()->detectEnvironment(fn () => $environment);

        get(route('about'))->assertOk()->assertDontSee('data-environment-badge', escape: false);
    })->with(['production', 'testing']);

    it('stays hidden locally once switched off in App Settings', function () {
        app()->detectEnvironment(fn () => 'local');

        ApplicationDashboard::query()->firstOrFail()->update(['show_environment_badge' => false]);

        get(route('about'))->assertOk()->assertDontSee('data-environment-badge', escape: false);
    });
});
