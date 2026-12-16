<?php

namespace App\Enums\Artists;

enum ArtistDirectorySort: string
{
    case MOST_RANKED = 'most_ranked';
    case RECENTLY_RANKED = 'recent';
    case MOST_DIVISIVE = 'divisive';
    case MOST_AGREED = 'agreed';
    case A_TO_Z = 'name';
    case THIS_MONTH = 'this_month';

    public function label(): string
    {
        return match ($this) {
            self::MOST_RANKED => 'Most ranked',
            self::RECENTLY_RANKED => 'Recently ranked',
            self::MOST_DIVISIVE => 'Most divisive',
            self::MOST_AGREED => 'Fans agree',
            self::A_TO_Z => 'A to Z',
            self::THIS_MONTH => 'This month',
        };
    }

    /**
     * The sort chips on the All artists tab.
     *
     * @return list<self>
     */
    public static function chips(): array
    {
        return [self::MOST_RANKED, self::RECENTLY_RANKED, self::MOST_DIVISIVE, self::A_TO_Z];
    }
}
