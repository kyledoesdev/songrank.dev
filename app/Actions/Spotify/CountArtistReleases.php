<?php

namespace App\Actions\Spotify;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Http;

final class CountArtistReleases
{
    /**
     * How many albums and singles the artist has, for one request. The groups match
     * GetArtistSongs and GetArtistAlbums, so the count is what a discography load walks.
     */
    public function handle(User $user, string $artistId): ?int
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
                'include_groups' => 'album,single',
                'limit' => 1,
            ])->throw()->json('total');
        } catch (Exception $e) {
            report($e);

            return null;
        }
    }
}
