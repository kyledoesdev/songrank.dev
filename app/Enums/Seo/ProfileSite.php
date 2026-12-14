<?php

namespace App\Enums\Seo;

use Illuminate\Support\Str;
use Illuminate\Support\Uri;

enum ProfileSite: string
{
    case INSTAGRAM = 'instagram.com';
    case THREADS = 'threads.com';
    case X = 'x.com';
    case BLUESKY = 'bsky.app';
    case TIKTOK = 'tiktok.com';
    case REDDIT = 'reddit.com';
    case YOUTUBE = 'youtube.com';
    case GITHUB = 'github.com';

    /**
     * The site a profile link points at, matching older domains a site still answers on.
     */
    public static function fromUrl(string $url): ?self
    {
        $host = Str::chopStart((string) Uri::of($url)->host(), 'www.');

        return match ($host) {
            'threads.net' => self::THREADS,
            'twitter.com' => self::X,
            default => self::tryFrom($host),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::INSTAGRAM => 'Instagram',
            self::THREADS => 'Threads',
            self::X => 'X',
            self::BLUESKY => 'Bluesky',
            self::TIKTOK => 'TikTok',
            self::REDDIT => 'Reddit',
            self::YOUTUBE => 'YouTube',
            self::GITHUB => 'GitHub',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::INSTAGRAM => 'fa-brands fa-instagram',
            self::THREADS => 'fa-brands fa-threads',
            self::X => 'fa-brands fa-x-twitter',
            self::BLUESKY => 'fa-brands fa-bluesky',
            self::TIKTOK => 'fa-brands fa-tiktok',
            self::REDDIT => 'fa-brands fa-reddit',
            self::YOUTUBE => 'fa-brands fa-youtube',
            self::GITHUB => 'fa-brands fa-github',
        };
    }
}
