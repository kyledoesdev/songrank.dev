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
        cache()->forget(ApplicationDashboard::CACHE_KEY);
    }
}
