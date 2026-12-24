<?php

namespace App\Actions\Spotify;

use App\Actions\Spotify\Concerns\InteractsWithSpotifyApi;
use App\Models\User;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class GetArtistSongs
{
    use InteractsWithSpotifyApi;

    public function handle(User $user, string $artistId): ?Collection
    {
        $success = (new RefreshToken)->handle($user);

        if (! $success) {
            return null;
        }

        try {
            $url = "https://api.spotify.com/v1/artists/{$artistId}/albums";
            $query = ['include_groups' => 'album,single', 'limit' => 50];

            $response = $this->get($user, $url, $query);

            $totalAlbumCount = $response->json('total');
            $songs = collect();

            for ($i = 0; $i < ceil($totalAlbumCount / 50); $i++) {
                if ($i > 0) {
                    $response = $this->get($user, $url, [...$query, 'offset' => $i * 50]);
                }

                $albums = collect($response->json('items'))->pluck('id');
                $albumRequests = array_chunk($albums->toArray(), 20);

                foreach ($albumRequests as $albumRequest) {
                    $albumIds = implode(',', $albumRequest);

                    $response = $this->get($user, 'https://api.spotify.com/v1/albums', [
                        'ids' => $albumIds,
                    ]);

                    $albums = collect($response->json('albums'));

                    $albums->each(function ($album) use ($songs) {
                        $albumSongs = collect($album['tracks']['items']);

                        $albumSongs->each(function ($song) use ($album, $songs) {
                            $songs->push([
                                'id' => $song['id'],
                                'name' => (string) $song['name'],
                                'uuid' => (string) Str::uuid(),
                                'cover' => data_get($album, 'images.0.url'),
                                'album_name' => (string) $album['name'],
                                'album_id' => $album['id'],
                                'album_type' => $album['album_type'],
                            ]);
                        });
                    });
                }
            }

            $songs = $songs->groupBy('name')->map->first();

        } catch (Exception $e) {
            report($e);

            return null;
        }

        return $songs;
    }
}
