<?php

use App\Filament\Resources\ApplicationDashboards\Pages\ManageApplicationDashboards;
use App\Models\ApplicationDashboard;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

describe('application settings form', function () {
    test('saving new seo terms replaces the cached ones', function () {
        $dashboard = ApplicationDashboard::query()->first();
        $dashboard->update(['seo_terms' => 'old terms']);

        expect(ApplicationDashboard::seoTerms())->toBe('old terms');

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->callAction(TestAction::make('edit')->table($dashboard), [
                'seo_terms' => 'music, rankings, tier lists',
            ])
            ->assertHasNoFormErrors();

        expect(ApplicationDashboard::seoTerms())->toBe('music, rankings, tier lists');
    });

    test('saving a new release cap replaces the cached one', function () {
        $dashboard = ApplicationDashboard::query()->first();

        expect(ApplicationDashboard::maxArtistReleases())->toBe($dashboard->max_artist_releases);

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->callAction(TestAction::make('edit')->table($dashboard), [
                'max_artist_releases' => $dashboard->max_artist_releases + 50,
            ])
            ->assertHasNoFormErrors();

        expect(ApplicationDashboard::maxArtistReleases())->toBe($dashboard->max_artist_releases + 50);
    });

    test('refuses a release cap below one', function () {
        $dashboard = ApplicationDashboard::query()->first();

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->callAction(TestAction::make('edit')->table($dashboard), [
                'max_artist_releases' => 0,
            ])
            ->assertHasFormErrors(['max_artist_releases' => 'min']);
    });

    test('saving new profiles and a description replaces the cached organization', function () {
        $dashboard = ApplicationDashboard::query()->first();

        expect(ApplicationDashboard::organization()['description'])->toBe($dashboard->site_description);

        $description = str_repeat('Rank songs two at a time. ', 5);

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->callAction(TestAction::make('edit')->table($dashboard), [
                'site_description' => $description,
                'organization_profiles' => ['https://x.com/songrank', 'https://instagram.com/songrank'],
                'founder_profiles' => ['https://kyledoes.dev'],
            ])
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
            ->callAction(TestAction::make('edit')->table($dashboard), [
                'site_description' => str_repeat('a', $length),
            ])
            ->assertHasFormErrors(['site_description']);
    })->with([109, 161]);

    test('refuses a profile that is not a link', function () {
        $dashboard = ApplicationDashboard::query()->first();

        Livewire::actingAs(kyle())
            ->test(ManageApplicationDashboards::class)
            ->callAction(TestAction::make('edit')->table($dashboard), [
                'organization_profiles' => ['songrank on x'],
            ])
            ->assertHasFormErrors(['organization_profiles.0']);
    });

    test('deleting the settings clears the cached terms', function () {
        $dashboard = ApplicationDashboard::query()->first();
        $dashboard->update(['seo_terms' => 'cached terms']);

        expect(ApplicationDashboard::seoTerms())->toBe('cached terms');

        $dashboard->delete();

        expect(cache()->has(ApplicationDashboard::SEO_TERMS_CACHE_KEY))->toBeFalse();
    });
});
