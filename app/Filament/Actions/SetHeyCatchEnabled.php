<?php

namespace App\Filament\Actions;

use App\Models\ApplicationDashboard;

final class SetHeyCatchEnabled
{
    /**
     * Switch HeyCatch on or off for the whole site. Saving the settings row
     * clears the cached switch, so the next page load follows it.
     */
    public function handle(bool $enabled): void
    {
        ApplicationDashboard::query()->first()?->update(['heycatch_enabled' => $enabled]);
    }
}
