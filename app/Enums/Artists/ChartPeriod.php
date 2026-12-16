<?php

namespace App\Enums\Artists;

enum ChartPeriod: string
{
    case ALL_TIME = 'all_time';
    case THIS_MONTH = 'this_month';

    public function label(): string
    {
        return match ($this) {
            self::ALL_TIME => 'All time',
            self::THIS_MONTH => 'This month',
        };
    }

    public function sort(): ArtistDirectorySort
    {
        return match ($this) {
            self::ALL_TIME => ArtistDirectorySort::MOST_RANKED,
            self::THIS_MONTH => ArtistDirectorySort::THIS_MONTH,
        };
    }
}
