<?php

use App\Models\Artist;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The name of the route the visitor came from: null when they followed a link
 * from another site, or came from a page of ours that no route matches.
 */
function prev_route(): ?string
{
    $previous = url()->previous();

    if (parse_url($previous, PHP_URL_HOST) !== request()->getHost()) {
        return null;
    }

    try {
        return Route::getRoutes()->match(request()->create($previous))->getName();
    } catch (HttpException) {
        return null;
    }
}

/**
 * A placeholder artist for a search box. Cached, because a random row is an
 * unindexable table scan and nobody notices it is the same name for an hour.
 */
function random_artist(): string
{
    return cache()->remember(
        'random-artist',
        now()->addHour(),
        fn () => Artist::query()->randomName() ?? '',
    );
}

function logo(): string
{
    return asset(auth()->user()?->is_pro ? 'images/pro-logo.png' : 'images/logo.png');
}

function possessive(string $name): string
{
    return str_ends_with($name, 's')
        ? $name."'"
        : $name."'s";
}

function short_number(int $number): string
{
    return match (true) {
        $number >= 1000000 => round($number / 1000000, 1).'m',
        $number >= 1000 => round($number / 1000, 1).'k',
        default => (string) $number,
    };
}

/**
 * The same Spotify picture at the smallest size that is at least $size pixels.
 * Spotify encodes the size in the image id, so anything it does not recognise comes back unchanged.
 */
function spotify_image(?string $url, int $size): ?string
{
    $sizes = [
        'ab6761610000' => [160 => 'f178', 320 => '5174', 640 => 'e5eb'],
        'ab67616d0000' => [64 => '4851', 300 => '1e02', 640 => 'b273'],
    ];

    if (is_null($url) || ! preg_match('~/image/(ab6761610000|ab67616d0000)([0-9a-f]{4})~', $url, $match)) {
        return $url;
    }

    $family = $sizes[$match[1]];
    $code = collect($family)->first(fn (string $code, int $width) => $width >= $size, end($family));

    return str_replace($match[1].$match[2], $match[1].$code, $url);
}
