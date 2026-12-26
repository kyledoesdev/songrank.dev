<?php

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Mockery\MockInterface;
use SocialiteProviders\Manager\OAuth2\User as SpotifyUser;

/*
| Faked Spotify responses, in the envelopes the search endpoints return.
|
| The defaults all describe Tame Impala's Currents, so a failing assertion
| reads like a record rather than like "album-1".
*/

function fakeSearch(string $key, array $items): void
{
    Http::fake([
        'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
        'https://api.spotify.com/v1/search*' => Http::response([$key => ['items' => $items]]),
    ]);
}

function fakeDiscography(int $total, array $items): void
{
    Http::fake([
        'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
        'https://api.spotify.com/v1/artists/*' => Http::response([
            'total' => $total,
            'items' => $items,
        ]),
    ]);
}

/**
 * An artist with nothing of their own on Spotify, the way a record label's page
 * often is: no albums or singles, only `$compilations` compilations.
 */
function fakeCompilationsOnlyArtist(int $compilations): void
{
    Http::fake([
        'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
        'https://api.spotify.com/v1/artists/*/albums*' => fn (Request $request) => Http::response([
            'total' => str_contains($request->url(), 'include_groups=compilation') ? $compilations : 0,
            'items' => [],
        ]),
    ]);
}

/**
 * An artist whose albums hold the given tracks, answered the way the artist's
 * song list is read: its albums a page at a time, then their tracks in batches.
 * `$releases` is the catalog size Spotify reports, which the release cap reads.
 *
 * @param  list<array<string, mixed>>  $albums
 */
function fakeArtistAlbums(array $albums, ?int $releases = null): void
{
    Http::fake([
        'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
        'https://api.spotify.com/v1/artists/*/albums*' => Http::response([
            'total' => $releases ?? count($albums),
            'items' => collect($albums)->map(fn (array $album) => ['id' => $album['id']])->all(),
        ]),
        'https://api.spotify.com/v1/albums*' => Http::response(['albums' => $albums]),
    ]);
}

/**
 * @param  list<PromiseInterface|null>  $batches
 */
function fakeRateLimitedArtist(?PromiseInterface $count = null, array $batches = []): void
{
    $albums = collect(range(1, 40))->map(fn (int $number) => spotifyAlbum(['id' => "album-{$number}-id", 'name' => "Album {$number}"]));

    Http::fake([
        'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
        'https://api.spotify.com/v1/artists/*/albums*' => fn (Request $request) => $count && (int) $request['limit'] === 1
            ? $count
            : Http::response(['total' => $albums->count(), 'items' => $albums->all()]),
        'https://api.spotify.com/v1/albums*' => function (Request $request) use (&$batches) {
            return array_shift($batches) ?? Http::response([
                'albums' => collect(explode(',', $request['ids']))
                    ->map(fn (string $id) => spotifyAlbumWithTracks($id, 'album', [["{$id}-track", "Track on {$id}"]]))
                    ->all(),
            ]);
        },
    ]);
}

function spotifyRateLimit(int $retryAfter): PromiseInterface
{
    return Http::response(['error' => ['status' => 429]], 429, ['Retry-After' => $retryAfter]);
}

/**
 * @param  list<array{0: string, 1: string}>  $tracks  id and name
 * @return array<string, mixed>
 */
function spotifyAlbumWithTracks(string $id, string $type, array $tracks): array
{
    return [
        'id' => $id,
        'name' => ucfirst(str_replace('-id', '', $id)),
        'album_type' => $type,
        'images' => [['url' => "https://example.test/{$id}.png"]],
        'tracks' => ['items' => collect($tracks)->map(fn (array $track) => ['id' => $track[0], 'name' => $track[1]])->all()],
    ];
}

/**
 * A podcast holding the given episodes, answered the way the show search reads
 * it: the show itself, then its episodes a page at a time.
 *
 * @param  list<array{0: string, 1: string}>  $episodes  id and name
 */
function fakeShow(array $episodes): void
{
    Http::fake([
        'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
        'https://api.spotify.com/v1/shows/song-exploder-id/episodes*' => Http::response([
            'items' => collect($episodes)->map(fn (array $episode) => [
                'id' => $episode[0],
                'name' => $episode[1],
                'images' => [['url' => "https://example.test/{$episode[0]}.png"]],
            ])->all(),
        ]),
        'https://api.spotify.com/v1/shows/song-exploder-id' => Http::response([
            'id' => 'song-exploder-id',
            'name' => 'Song Exploder',
            'description' => 'Musicians take apart their songs',
            'publisher' => 'Hrishikesh Hirway',
            'images' => [['url' => 'https://example.test/song-exploder.png']],
            'total_episodes' => count($episodes),
        ]),
    ]);
}

/**
 * A public playlist holding the given tracks, answered the way the playlist
 * search reads it: the playlist itself, then its tracks a page at a time.
 */
function fakePlaylist(array $tracks, array $overrides = [], ?int $total = null): void
{
    $playlist = array_merge([
        'id' => 'psych-rock-id',
        'name' => 'Psych Rock',
        'description' => 'Everything Kevin Parker touched',
        'owner' => ['id' => 'playlist-owner-id', 'display_name' => 'Playlist Owner'],
        'images' => [['url' => 'https://example.test/psych-rock.png']],
    ], $overrides);

    Http::fake([
        'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
        "https://api.spotify.com/v1/playlists/{$playlist['id']}/tracks*" => Http::response([
            'items' => collect($tracks)->map(fn (array $track) => ['track' => $track])->all(),
        ]),
        "https://api.spotify.com/v1/playlists/{$playlist['id']}" => Http::response([
            ...$playlist,
            'tracks' => ['total' => $total ?? count($tracks)],
        ]),
    ]);
}

function spotifyArtist(array $overrides = []): array
{
    return array_merge([
        'id' => 'tame-impala-id',
        'name' => 'Tame Impala',
        'images' => [['url' => 'https://example.test/tame-impala.png']],
    ], $overrides);
}

function spotifyAlbum(array $overrides = []): array
{
    return array_merge([
        'id' => 'currents-id',
        'name' => 'Currents',
        'album_type' => 'album',
        'release_date' => '2015-07-17',
        'total_tracks' => 13,
        'images' => [['url' => 'https://example.test/currents.png']],
        'artists' => [['id' => 'tame-impala-id', 'name' => 'Tame Impala']],
    ], $overrides);
}

function spotifyTrack(array $overrides = []): array
{
    return array_merge([
        'id' => 'less-i-know-id',
        'name' => 'The Less I Know The Better',
        'artists' => [['id' => 'tame-impala-id', 'name' => 'Tame Impala', 'type' => 'artist']],
        'album' => [
            'name' => 'Currents',
            'images' => [['url' => 'https://example.test/currents.png']],
        ],
    ], $overrides);
}

/*
| Spotify sign-in stand-ins: Socialite hands back the given Spotify user, or throws.
*/

function fakeSpotifyLogin(string $id, ?string $email, string $name = 'Test User', ?string $avatar = 'https://example.com/avatar.png'): void
{
    $spotifyUser = new SpotifyUser;
    $spotifyUser->id = $id;
    $spotifyUser->name = $name;
    $spotifyUser->email = $email;
    $spotifyUser->avatar = $avatar;
    $spotifyUser->token = 'token';
    $spotifyUser->refreshToken = 'refresh-token';

    fakeSpotifyProvider(fn (MockInterface $provider) => $provider->shouldReceive('user')->andReturn($spotifyUser));
}

function fakeSpotifyCallbackFailure(Throwable $exception): void
{
    fakeSpotifyProvider(fn (MockInterface $provider) => $provider->shouldReceive('user')->andThrow($exception));
}

function fakeSpotifyProvider(Closure $expectation): void
{
    $provider = Mockery::mock(Provider::class);

    $expectation($provider);

    Socialite::shouldReceive('driver')->with('spotify')->andReturn($provider);
}
