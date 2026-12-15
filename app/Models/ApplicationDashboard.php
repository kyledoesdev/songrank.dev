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

    public const string CACHE_KEY = 'application-dashboard';

    public const int DEFAULT_MAX_ARTIST_RELEASES = 200;

    public const int DEFAULT_MIN_ARTIST_PAGE_RANKINGS = 3;

    protected $table = 'application_dashboard';

    protected $fillable = [
        'name',
        'about_page',
        'support_page',
        'version',
        'slideshow_speed',
        'max_artist_releases',
        'min_artist_page_rankings',
        'heycatch_enabled',
        'show_environment_badge',
        'seo_terms',
        'site_description',
        'organization_profiles',
        'founder_profiles',
    ];

    protected function casts(): array
    {
        return [
            'max_artist_releases' => 'integer',
            'min_artist_page_rankings' => 'integer',
            'heycatch_enabled' => 'boolean',
            'show_environment_badge' => 'boolean',
            'organization_profiles' => 'array',
            'founder_profiles' => 'array',
        ];
    }

    /**
     * The settings row, cached until it is saved because nearly every page reads from it.
     */
    public static function current(): ?self
    {
        $attributes = cache()->remember(self::CACHE_KEY, now()->addWeek(), fn () => self::query()->first()?->getAttributes());

        return ! is_null($attributes) ? (new self)->newFromBuilder($attributes) : null;
    }

    public static function seoTerms(): string
    {
        return (string) self::current()?->seo_terms;
    }

    /**
     * The most releases an artist can have before a discography load is refused.
     */
    public static function maxArtistReleases(): int
    {
        return self::current()?->max_artist_releases ?? self::DEFAULT_MAX_ARTIST_RELEASES;
    }

    /**
     * How many public rankings an artist needs before their page is shown in full and indexed.
     */
    public static function minArtistPageRankings(): int
    {
        return self::current()?->min_artist_page_rankings ?? self::DEFAULT_MIN_ARTIST_PAGE_RANKINGS;
    }

    public static function heycatchEnabled(): bool
    {
        return self::current()?->heycatch_enabled ?? true;
    }

    public static function showEnvironmentBadge(): bool
    {
        return self::current()?->show_environment_badge ?? true;
    }

    /**
     * The site description and the profiles behind SongRank, for the meta description and Organization schema.
     *
     * @return array{description: string, profiles: list<string>, founder_profiles: list<string>}
     */
    public static function organization(): array
    {
        $dashboard = self::current();

        return [
            'description' => (string) $dashboard?->site_description,
            'profiles' => array_values($dashboard?->organization_profiles ?? []),
            'founder_profiles' => array_values($dashboard?->founder_profiles ?? []),
        ];
    }
}
