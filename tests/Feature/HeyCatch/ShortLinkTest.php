<?php

use function Pest\Laravel\get;

describe('the HeyCatch short links', function () {
    it('tags a platform letter with its source', function (string $character, string $platform) {
        get("/{$character}")->assertRedirect('/?'.http_build_query([
            'utm_source' => $platform,
            'utm_campaign' => 'heycatch',
            'utm_content' => $character,
        ]));
    })->with([['x', 'x'], ['r', 'reddit'], ['i', 'instagram'], ['h', 'threads']]);

    it('tags every other letter and digit with the campaign only', function (string $character) {
        get("/{$character}")->assertRedirect('/?'.http_build_query([
            'utm_campaign' => 'heycatch',
            'utm_content' => $character,
        ]));
    })->with(['a', 'q', 'z', '0', '9']);

    it('leaves the home page and longer paths alone', function () {
        get(route('welcome'))->assertOk();
        get('/ab')->assertNotFound();
    });
});
