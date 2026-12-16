<?php

namespace App\Models;

use App\QueryBuilders\ArtistPageQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseEloquentBuilder(ArtistPageQueryBuilder::class)]
class ArtistPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'artist_id',
        'public_rankings_count',
        'public_tierlists_count',
        'public_reviews_count',
        'contributors_count',
        'rankers_count',
        'average_review_stars',
        'agreement',
        'rankings_this_month',
        'monthly_rankings',
        'typical_ranking_id',
        'insights',
        'last_ranked_at',
        'stale_at',
        'built_at',
    ];

    protected function casts(): array
    {
        return [
            'average_review_stars' => 'float',
            'agreement' => 'float',
            'monthly_rankings' => 'array',
            'insights' => 'array',
            'last_ranked_at' => 'datetime',
            'stale_at' => 'datetime',
            'built_at' => 'datetime',
        ];
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function typicalRanking(): BelongsTo
    {
        return $this->belongsTo(Ranking::class, 'typical_ranking_id');
    }

    public function trackScores(): HasMany
    {
        return $this->hasMany(ArtistTrackScore::class)->orderBy('position');
    }

    public function topTrack(): HasOne
    {
        return $this->hasOne(ArtistTrackScore::class)->where('position', 1);
    }

    public function isPublished(): bool
    {
        return $this->public_rankings_count >= ApplicationDashboard::minArtistPageRankings();
    }
}
