<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Filament');

pest()->extend(TestCase::class)
    ->in('Platform');

pest()->in('Feature/HeyCatch')->beforeEach(function () {
    if (! config('heycatch.installed')) {
        $this->markTestSkipped('HeyCatch is not installed.');
    }
});

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
|
| Helper names are global, so they have to stay unique across the whole suite.
| They are grouped by the domain they build for rather than piled into this
| file; anything used by a single test file still lives at the bottom of it.
|
*/

require_once __DIR__.'/Helpers/users.php';
require_once __DIR__.'/Helpers/rankings.php';
require_once __DIR__.'/Helpers/tierlists.php';
require_once __DIR__.'/Helpers/reviews.php';
require_once __DIR__.'/Helpers/artists.php';
require_once __DIR__.'/Helpers/catalog.php';
require_once __DIR__.'/Helpers/spotify.php';
require_once __DIR__.'/Helpers/stripe.php';
require_once __DIR__.'/Helpers/alerts.php';
require_once __DIR__.'/Helpers/filament.php';
require_once __DIR__.'/Helpers/seo.php';
