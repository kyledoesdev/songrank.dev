<?php

use App\Filament\Resources\ApplicationDashboards\Pages\ManageApplicationDashboards;
use App\Models\ApplicationDashboard;
use Livewire\Livewire;

describe('application settings form', function () {
    test('groups the settings into sections', function () {
        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->assertSchemaComponentExists('general')
            ->assertSchemaComponentExists('artists')
            ->assertSchemaComponentExists('pages')
            ->assertSchemaComponentExists('search-engines');
    });

    test('opens the one settings row on the page itself', function () {
        $dashboard = ApplicationDashboard::query()->first();

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->assertOk()
            ->assertSchemaStateSet([
                'max_artist_releases' => $dashboard->max_artist_releases,
                'min_artist_page_rankings' => $dashboard->min_artist_page_rankings,
            ]);
    });

    test('saving new seo terms replaces the cached ones', function () {
        $dashboard = ApplicationDashboard::query()->first();
        $dashboard->update(['seo_terms' => 'old terms']);

        expect(ApplicationDashboard::seoTerms())->toBe('old terms');

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'seo_terms' => 'music, rankings, tier lists',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(ApplicationDashboard::seoTerms())->toBe('music, rankings, tier lists');
    });

    test('saving a new release cap replaces the cached one', function () {
        $dashboard = ApplicationDashboard::query()->first();

        expect(ApplicationDashboard::maxArtistReleases())->toBe($dashboard->max_artist_releases);

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'max_artist_releases' => $dashboard->max_artist_releases + 50,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(ApplicationDashboard::maxArtistReleases())->toBe($dashboard->max_artist_releases + 50);
    });

    test('refuses a release cap below one', function () {
        $dashboard = ApplicationDashboard::query()->first();

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'max_artist_releases' => 0,
            ])
            ->call('save')
            ->assertHasFormErrors(['max_artist_releases' => 'min']);
    });

    test('saving a new artist page threshold replaces the cached one', function () {
        $dashboard = ApplicationDashboard::query()->first();

        expect(ApplicationDashboard::minArtistPageRankings())->toBe($dashboard->min_artist_page_rankings);

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'min_artist_page_rankings' => $dashboard->min_artist_page_rankings + 2,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(ApplicationDashboard::minArtistPageRankings())->toBe($dashboard->min_artist_page_rankings + 2);
    });

    test('refuses an artist page threshold below one', function () {
        $dashboard = ApplicationDashboard::query()->first();

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'min_artist_page_rankings' => 0,
            ])
            ->call('save')
            ->assertHasFormErrors(['min_artist_page_rankings' => 'min']);
    });

    test('saving new profiles and a description replaces the cached organization', function () {
        $dashboard = ApplicationDashboard::query()->first();

        expect(ApplicationDashboard::organization()['description'])->toBe($dashboard->site_description);

        $description = str_repeat('Rank songs two at a time. ', 5);

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'site_description' => $description,
                'organization_profiles' => ['https://x.com/songrank', 'https://instagram.com/songrank'],
                'founder_profiles' => ['https://kyledoes.dev'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(ApplicationDashboard::organization())->toBe([
            'description' => $description,
            'profiles' => ['https://x.com/songrank', 'https://instagram.com/songrank'],
            'founder_profiles' => ['https://kyledoes.dev'],
        ]);
    });

    test('refuses a description search results would cut off or pad', function (int $length) {
        $dashboard = ApplicationDashboard::query()->first();

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'site_description' => str_repeat('a', $length),
            ])
            ->call('save')
            ->assertHasFormErrors(['site_description']);
    })->with([109, 161]);

    test('refuses a profile that is not a link', function () {
        $dashboard = ApplicationDashboard::query()->first();

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->fillForm([
                'organization_profiles' => ['songrank on x'],
            ])
            ->call('save')
            ->assertHasFormErrors(['organization_profiles.0']);
    });

    test('deleting the settings clears the cached terms', function () {
        $dashboard = ApplicationDashboard::query()->first();
        $dashboard->update(['seo_terms' => 'cached terms']);

        expect(ApplicationDashboard::seoTerms())->toBe('cached terms');

        $dashboard->delete();

        expect(cache()->has(ApplicationDashboard::CACHE_KEY))->toBeFalse();
    });
});
