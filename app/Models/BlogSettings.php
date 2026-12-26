<?php

namespace App\Models;

use App\Observers\BlogSettingsObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/** One row, edited from the Blog Posts admin page. Until it is first saved, the defaults below apply. */
#[ObservedBy(BlogSettingsObserver::class)]
class BlogSettings extends Model
{
    public const string CACHE_KEY = 'blog-settings';

    protected $fillable = [
        'posts_per_page',
        'feed_posts',
        'words_per_minute',
        'view_after_seconds',
        'bots',
    ];

    protected $attributes = [
        'posts_per_page' => 12,
        'feed_posts' => 20,
        'words_per_minute' => 220,
        'view_after_seconds' => 5,
        'bots' => '["bot","crawl","spider","slurp","headless","lighthouse","preview","facebookexternalhit","embedly","curl","wget","python","axios","node-fetch","go-http","java/"]',
    ];

    protected function casts(): array
    {
        return [
            'posts_per_page' => 'integer',
            'feed_posts' => 'integer',
            'words_per_minute' => 'integer',
            'view_after_seconds' => 'integer',
            'bots' => 'array',
        ];
    }

    public static function current(): self
    {
        $attributes = cache()->memo()->rememberForever(
            self::CACHE_KEY,
            fn (): array => self::query()->firstOrNew()->getAttributes(),
        );

        return (new self)->newFromBuilder($attributes);
    }
}
