<?php

namespace App\Actions\Spotify;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Http;

final class CountArtistReleases
{
    /**
     * How many releases the artist has in the given groups, for one request. The default
     * groups match GetArtistSongs and GetArtistAlbums, so that count is what a discography
     * load walks. Labels on Spotify often have nothing there but compilations.
     */
    public function handle(User $user, string $artistId, string $groups = 'album,single'): ?int
    {
        $success = (new RefreshToken)->handle($user);

        if (! $success) {
            return null;
        }

        try {
            return (int) Http::withHeaders([
                'Authorization' => 'Bearer '.$user->external_token,
                'Content-Type' => 'application/json',
            ])->get("https://api.spotify.com/v1/artists/{$artistId}/albums", [
                'include_groups' => $groups,
                'limit' => 1,
            ])->throw()->json('total');
        } catch (Exception $e) {
            report($e);

            return null;
        }
    }
}
