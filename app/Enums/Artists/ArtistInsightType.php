<?php

namespace App\Enums\Artists;

use App\Models\Artist;
use App\Models\ArtistTrackScore;

enum ArtistInsightType: string
{
    case FAN_FAVORITE = 'fan_favorite';
    case CONSENSUS_NUMBER_ONE = 'consensus_number_one';
    case MOST_DIVISIVE = 'most_divisive';
    case DEEP_CUT = 'deep_cut';
    case CONSENSUS = 'consensus';
    case TRENDING = 'trending';

    public function label(): string
    {
        return match ($this) {
            self::FAN_FAVORITE => 'Fan favorite',
            self::CONSENSUS_NUMBER_ONE => 'The clear number one',
            self::MOST_DIVISIVE => 'Most divisive',
            self::DEEP_CUT => 'Deep cut',
            self::CONSENSUS => 'Fans agree',
            self::TRENDING => 'Trending',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::FAN_FAVORITE => 'fa-heart',
            self::CONSENSUS_NUMBER_ONE => 'fa-crown',
            self::MOST_DIVISIVE => 'fa-scale-unbalanced',
            self::DEEP_CUT => 'fa-gem',
            self::CONSENSUS => 'fa-handshake',
            self::TRENDING => 'fa-fire',
        };
    }

    /**
     * Full class names, so Tailwind finds every one of them in the source.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::FAN_FAVORITE => 'bg-purple-100 text-purple-700',
            self::CONSENSUS_NUMBER_ONE => 'bg-amber-100 text-amber-700',
            self::MOST_DIVISIVE => 'bg-red-100 text-red-700',
            self::DEEP_CUT => 'bg-blue-100 text-blue-700',
            self::CONSENSUS => 'bg-green-100 text-green-700',
            self::TRENDING => 'bg-yellow-100 text-yellow-700',
        };
    }

    /**
     * @param  array<string, int|float>  $numbers
     */
    public function sentence(Artist $artist, ?ArtistTrackScore $track, array $numbers): string
    {
        $title = $track?->title;

        return match ($this) {
            self::FAN_FAVORITE => "{$title} makes the top 10 in {$numbers['top_ten_count']} of {$numbers['top_ten_eligible']} long rankings.",
            self::CONSENSUS_NUMBER_ONE => "{$title} is ranked first in {$numbers['first_count']} of {$numbers['rankings']} rankings.",
            self::MOST_DIVISIVE => "{$title} lands in the top 10 {$numbers['top_ten_count']} times and the bottom 10 {$numbers['bottom_ten_count']} times.",
            self::DEEP_CUT => "{$title} is in only {$numbers['appearances']} of {$numbers['rankings']} rankings, but the people who include it rank it high.",
            self::CONSENSUS => "Fans mostly agree on how {$artist->artist_name}'s songs stack up.",
            self::TRENDING => "{$numbers['rankings']} new rankings of {$artist->artist_name} in the last {$numbers['days']} days.",
        };
    }
}
