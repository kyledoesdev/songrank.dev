<?php

namespace App\Models;

use App\QueryBuilders\ArtistTrackScoreQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseEloquentBuilder(ArtistTrackScoreQueryBuilder::class)]
class ArtistTrackScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'artist_page_id',
        'track_key',
        'title',
        'spotify_song_id',
        'cover',
        'position',
        'score',
        'mean_percentile',
        'spread',
        'appearances',
        'top_ten_count',
        'top_ten_eligible',
        'bottom_ten_count',
        'first_count',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'mean_percentile' => 'float',
            'spread' => 'float',
        ];
    }

    public function artistPage(): BelongsTo
    {
        return $this->belongsTo(ArtistPage::class);
    }
}
