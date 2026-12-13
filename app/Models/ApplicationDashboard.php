<?php

namespace App\Models;

use App\Observers\ApplicationDashboardObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(ApplicationDashboardObserver::class)]
class ApplicationDashboard extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const string SEO_TERMS_CACHE_KEY = 'seo-terms';

    public const string MAX_ARTIST_RELEASES_CACHE_KEY = 'max-artist-releases';

    public const int DEFAULT_MAX_ARTIST_RELEASES = 200;

    public const string HEYCATCH_ENABLED_CACHE_KEY = 'heycatch-enabled';

    public const string ORGANIZATION_CACHE_KEY = 'organization';

    protected $table = 'application_dashboard';

    protected $fillable = [
        'name',
        'about_page',
        'support_page',
        'version',
        'slideshow_speed',
        'max_artist_releases',
        'heycatch_enabled',
        'seo_terms',
        'site_description',
        'organization_profiles',
        'founder_profiles',
    ];

    protected function casts(): array
    {
        return [
            'heycatch_enabled' => 'boolean',
            'organization_profiles' => 'array',
            'founder_profiles' => 'array',
        ];
    }

    /**
     * The meta keywords every page renders, cached because the head is built on every request.
     */
    public static function seoTerms(): string
    {
        return cache()->remember(self::SEO_TERMS_CACHE_KEY, now()->addWeek(), fn () => (string) self::query()->first()?->seo_terms);
    }

    /**
     * The most releases an artist can have before a discography load is refused. Labels
     * like Monstercat list thousands, and walking them all outlasts the request.
     */
    public static function maxArtistReleases(): int
    {
        return cache()->remember(
            self::MAX_ARTIST_RELEASES_CACHE_KEY,
            now()->addWeek(),
            fn () => (int) (self::query()->value('max_artist_releases') ?? self::DEFAULT_MAX_ARTIST_RELEASES),
        );
    }

    /**
     * Whether HeyCatch is switched on from the admin dashboard. Read on every
     * page for the tracking script, so it is cached until the row is saved.
     */
    public static function heycatchEnabled(): bool
    {
        return cache()->remember(
            self::HEYCATCH_ENABLED_CACHE_KEY,
            now()->addWeek(),
            fn () => (bool) (self::query()->value('heycatch_enabled') ?? true),
        );
    }

    /**
     * The site description and the profiles behind SongRank, read on every page for
     * the meta description and Organization schema, so cached until the row is saved.
     *
     * @return array{description: string, profiles: list<string>, founder_profiles: list<string>}
     */
    public static function organization(): array
    {
        return cache()->remember(self::ORGANIZATION_CACHE_KEY, now()->addWeek(), function (): array {
            $dashboard = self::query()->first(['site_description', 'organization_profiles', 'founder_profiles']);

            return [
                'description' => (string) $dashboard?->site_description,
                'profiles' => array_values($dashboard?->organization_profiles ?? []),
                'founder_profiles' => array_values($dashboard?->founder_profiles ?? []),
            ];
        });
    }
}
