<?php

use App\Models\ApplicationDashboard;

describe('cached app settings', function () {
    it('reads every setting from one cached row', function () {
        ApplicationDashboard::current();

        $queries = queriesRunBy(function () {
            ApplicationDashboard::seoTerms();
            ApplicationDashboard::maxArtistReleases();
            ApplicationDashboard::minArtistPageRankings();
            ApplicationDashboard::showEnvironmentBadge();
            ApplicationDashboard::organization();
        });

        expect($queries)->toBe(0)
            ->and(cache()->has(ApplicationDashboard::CACHE_KEY))->toBeTrue();
    });

    it('reads the saved values once the row changes', function () {
        $dashboard = ApplicationDashboard::query()->firstOrFail();
        ApplicationDashboard::current();

        $dashboard->update(['max_artist_releases' => $dashboard->max_artist_releases + 1]);

        expect(ApplicationDashboard::maxArtistReleases())->toBe($dashboard->max_artist_releases);
    });
});
