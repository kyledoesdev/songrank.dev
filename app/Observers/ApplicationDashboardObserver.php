<?php

namespace App\Observers;

use App\Models\ApplicationDashboard;

class ApplicationDashboardObserver
{
    public function saved(ApplicationDashboard $dashboard): void
    {
        $this->forgetCachedSettings();
    }

    public function deleted(ApplicationDashboard $dashboard): void
    {
        $this->forgetCachedSettings();
    }

    private function forgetCachedSettings(): void
    {
        cache()->forget(ApplicationDashboard::SEO_TERMS_CACHE_KEY);
        cache()->forget(ApplicationDashboard::MAX_ARTIST_RELEASES_CACHE_KEY);
        cache()->forget(ApplicationDashboard::HEYCATCH_ENABLED_CACHE_KEY);
        cache()->forget(ApplicationDashboard::ORGANIZATION_CACHE_KEY);
    }
}
