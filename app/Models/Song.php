<?php

namespace App\Models;

use App\QueryBuilders\SongQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[UseEloquentBuilder(SongQueryBuilder::class)]
class Song extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'ranking_id',
        'spotify_song_id',
        'uuid',
        'title',
        'rank',
        'cover',
    ];

    public static function boot()
    {
        parent::boot();

        static::addGlobalScope('default_order', fn (Builder $query) => $query->orderBy('rank', 'asc'));
    }

    protected function casts(): array
    {
        return [
            'featured_artist' => 'boolean',
        ];
    }

    public function ranking(): BelongsTo
    {
        return $this->belongsTo(Ranking::class);
    }

    public function artist(): HasOne
    {
        return $this->hasOne(Artist::class, 'id', 'artist_id');
    }

    /**
     * The title with curly quotes made straight, including the ones older rows hold
     * garbled ("Donâ€™t"), so one song is never split across spellings.
     */
    public function cleanTitle(): string
    {
        return Str::of($this->title)
            ->replace(["\u{00E2}\u{20AC}\u{2122}", "\u{00E2}\u{20AC}\u{02DC}", "\u{2019}", "\u{2018}"], "'")
            ->replace(["\u{00E2}\u{20AC}\u{0153}", "\u{00E2}\u{20AC}\u{009D}", "\u{201C}", "\u{201D}"], '"')
            ->squish()
            ->toString();
    }

    /**
     * Who the song is across rankings. Spotify lists one song under several ids
     * (the single, the album, the deluxe), so the key is the title, the same way
     * an artist's track list is deduplicated before ranking.
     */
    public function trackKey(): string
    {
        return sha1(Str::lower($this->cleanTitle()));
    }
}
