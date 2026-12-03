<?php

namespace App\Models;

use App\Contracts\SpotifyEntity;
use App\QueryBuilders\SearchedEntityQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something on Spotify that people have picked from a search. `entity_type` is the
 * morph alias of what it would become locally (artist, album, track, playlist, show),
 * and `release_count` is how many albums and singles an artist had when last checked.
 */
#[UseEloquentBuilder(SearchedEntityQueryBuilder::class)]
class SearchedEntity extends Model implements SpotifyEntity
{
    use HasFactory;

    protected $fillable = [
        'entity_type',
        'spotify_id',
        'name',
        'cover',
        'release_count',
    ];

    protected function casts(): array
    {
        return [
            'release_count' => 'integer',
        ];
    }

    /* Relationships */

    public function picks(): HasMany
    {
        return $this->hasMany(SearchPick::class);
    }

    /* Contracts */

    public function cover(): ?string
    {
        return $this->attributes['cover'] ?? null;
    }

    public function name(): string
    {
        return $this->attributes['name'];
    }

    public function spotifyId(): string
    {
        return $this->spotify_id;
    }

    public function spotifyUrl(): string
    {
        return "https://open.spotify.com/{$this->entity_type}/{$this->spotify_id}";
    }
}
