<?php

namespace App\Actions\Artists;

use App\Models\User;

final class SetArtistsSpotlightHidden
{
    public function handle(User $user, bool $hidden): void
    {
        $user->preferences()->updateOrCreate([], ['artists_spotlight_hidden_at' => $hidden ? now() : null]);
    }
}
