<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\get;

beforeEach(function () {
    Http::fake();
});

describe('the HeyCatch signup event', function () {
    beforeEach(function () {
        config(['heycatch.enabled' => true]);
    });

    test('a new account is reported as a signup', function () {
        fakeSpotifyLogin(id: 'spotify-abc', email: 'new@example.com');

        get(route('spotify.process_login'));

        $user = User::firstWhere('spotify_id', 'spotify-abc');

        Http::assertSent(fn ($request) => $request->url() === config('heycatch.capture_url')
            && $request['event'] === 'signup_completed'
            && $request['distinct_id'] === (string) $user->getKey()
            && $request['properties']['$set'] === ['plan' => 'free', 'name' => $user->name]);
    });

    test('a returning user is not reported again', function () {
        User::factory()->createOne(['spotify_id' => 'spotify-abc']);
        fakeSpotifyLogin(id: 'spotify-abc', email: 'new@example.com');

        get(route('spotify.process_login'))->assertRedirect(route('dashboard'));

        Http::assertNotSent(fn ($request) => $request->url() === config('heycatch.capture_url'));
    });

    test('a restored account is not reported as a signup', function () {
        User::factory()->createOne(['spotify_id' => 'spotify-abc'])->delete();
        fakeSpotifyLogin(id: 'spotify-abc', email: 'new@example.com');

        get(route('spotify.process_login'))->assertRedirect(route('dashboard'));

        Http::assertNotSent(fn ($request) => $request->url() === config('heycatch.capture_url'));
    });
});
