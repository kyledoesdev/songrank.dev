<?php

namespace App\Enums\Artists;

use App\Models\ArtistPage;

enum ArtistChartCard: string
{
    case TRENDING = 'trending';
    case AGREED = 'agreed';
    case SPLIT = 'split';

    public function label(): string
    {
        return match ($this) {
            self::TRENDING => 'Trending this month',
            self::AGREED => 'Fans agree most',
            self::SPLIT => 'Fans can\'t agree',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::TRENDING => 'fire',
            self::AGREED => 'handshake',
            self::SPLIT => 'scale',
        };
    }

    public function iconColor(): string
    {
        return match ($this) {
            self::TRENDING => 'text-amber-500',
            self::AGREED => 'text-green-500',
            self::SPLIT => 'text-red-400',
        };
    }

    public function sort(): ArtistDirectorySort
    {
        return match ($this) {
            self::TRENDING => ArtistDirectorySort::THIS_MONTH,
            self::AGREED => ArtistDirectorySort::MOST_AGREED,
            self::SPLIT => ArtistDirectorySort::MOST_DIVISIVE,
        };
    }

    /**
     * The number beside each artist. Agreement orders the lists but is never shown.
     */
    public function figure(ArtistPage $page): int
    {
        return match ($this) {
            self::TRENDING => $page->rankings_this_month,
            self::AGREED, self::SPLIT => $page->public_rankings_count,
        };
    }
}
