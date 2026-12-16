<?php

describe('spotify_image', function () {
    it('picks the smallest stored size at least as big as asked', function (string $from, int $size, string $expected) {
        expect(spotify_image("https://i.scdn.co/image/{$from}aaaabbbbcccc", $size))
            ->toBe("https://i.scdn.co/image/{$expected}aaaabbbbcccc");
    })->with([
        'artist, small' => ['ab6761610000e5eb', 100, 'ab6761610000f178'],
        'artist, medium' => ['ab6761610000e5eb', 320, 'ab67616100005174'],
        'artist, larger than stored' => ['ab6761610000f178', 1000, 'ab6761610000e5eb'],
        'album, tiny' => ['ab67616d0000b273', 64, 'ab67616d00004851'],
        'album, medium' => ['ab67616d0000b273', 200, 'ab67616d00001e02'],
    ]);

    it('returns anything it does not recognise unchanged', function (?string $url) {
        expect(spotify_image($url, 64))->toBe($url);
    })->with([
        'null' => [null],
        'another host' => ['https://example.test/artist/cover.png'],
        'a mosaic' => ['https://mosaic.scdn.co/640/ab67616d0000b273aaaa'],
    ]);
});
