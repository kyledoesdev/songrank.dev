<?php

namespace App\Observers;

use App\Models\BlogSettings;

class BlogSettingsObserver
{
    public function saved(BlogSettings $settings): void
    {
        cache()->memo()->forget(BlogSettings::CACHE_KEY);
    }
}
