<?php

namespace App\Models;

use App\Contracts\SpotifyEntity;
use App\QueryBuilders\ArtistQueryBuilder;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[UseEloquentBuilder(ArtistQueryBuilder::class)]
class Artist extends Model implements SpotifyEntity
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'artist_id',
        'artist_name',
        'artist_img',
        'is_podcast',
    ];

    public static function boot()
    {
        parent::boot();

        static::addGlobalScope('default_order', fn (Builder $query) => $query->orderBy('artist_name', 'asc'));
    }

    public function casts(): array
    {
        return [
            'is_podcast' => 'boolean',
        ];
    }

    public function rankings(): MorphMany
    {
        return $this->morphMany(Ranking::class, 'source', 'type', 'source_id');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'subject');
    }

    public function tierlists(): MorphMany
    {
        return $this->morphMany(Tierlist::class, 'source');
    }

    public function tierlistItems(): MorphMany
    {
        return $this->morphMany(TierlistItem::class, 'entryable');
    }

    public function albums(): HasMany
    {
        return $this->hasMany(Album::class);
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }

    public function page(): HasOne
    {
        return $this->hasOne(ArtistPage::class);
    }

    public function cover(): ?string
    {
        return $this->artist_img;
    }

    public function name(): string
    {
        return $this->artist_name;
    }

    public function spotifyId(): string
    {
        return $this->artist_id;
    }

    public function spotifyUrl(): string
    {
        return "https://open.spotify.com/artist/{$this->artist_id}";
    }

    public function slug(): string
    {
        return Str::slug($this->artist_name);
    }

    public function pageRoute(): string
    {
        return route('artist', array_filter(['spotifyId' => $this->artist_id, 'slug' => $this->slug()]));
    }

    /**
     * The community page's address once it is published. Eager load `page` before calling this in a list.
     */
    public function pageUrl(): ?string
    {
        return $this->page?->isPublished() ? $this->pageRoute() : null;
    }
}
