<?php

use App\Filament\Pages\Dashboard;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

describe('admin dashboard', function () {
    test('groups the widgets into sections', function () {
        Livewire::actingAs(kyle())
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSchemaComponentExists('pro', 'content')
            ->assertSchemaComponentExists('users', 'content')
            ->assertSchemaComponentExists('content', 'content')
            ->assertSchemaComponentExists('searches', 'content');
    });

    test('loads the script that draws pictures on bar charts', function () {
        actingAs(kyle());

        get(Dashboard::getUrl())
            ->assertOk()
            ->assertSee('chart-bar-images', escape: false);
    });
});

describe('environment badge', function () {
    test('sits in the admin topbar on a local copy', function () {
        app()->detectEnvironment(fn () => 'local');

        actingAs(kyle());

        get(Dashboard::getUrl())
            ->assertOk()
            ->assertSee('data-environment-badge', escape: false);
    });

    test('stays out of the admin topbar anywhere else', function () {
        actingAs(kyle());

        get(Dashboard::getUrl())
            ->assertOk()
            ->assertDontSee('data-environment-badge', escape: false);
    });
});
