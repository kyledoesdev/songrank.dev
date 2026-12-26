<?php

namespace App\Enums\Artists;

enum ArtistShelf: string
{
    case MOST_RANKED = 'most_ranked';
    case FRESH = 'fresh';
    case DIVIDED = 'divided';

    public function label(): string
    {
        return match ($this) {
            self::MOST_RANKED => 'Most ranked',
            self::FRESH => 'Freshly ranked',
            self::DIVIDED => 'Fans can\'t agree',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::MOST_RANKED => 'trophy',
            self::FRESH => 'bolt',
            self::DIVIDED => 'scale',
        };
    }

    public function iconColor(): string
    {
        return match ($this) {
            self::MOST_RANKED => 'text-primary-icon',
            self::FRESH => 'text-amber-500',
            self::DIVIDED => 'text-red-400',
        };
    }

    public function seeAllUrl(): string
    {
        return match ($this) {
            self::MOST_RANKED => route('artists', ['tab' => ArtistsTab::ALL->value, 'sort' => ArtistDirectorySort::MOST_RANKED->value]),
            self::FRESH => route('artists', ['tab' => ArtistsTab::ALL->value, 'sort' => ArtistDirectorySort::RECENTLY_RANKED->value]),
            self::DIVIDED => route('artists', ['tab' => ArtistsTab::ALL->value, 'sort' => ArtistDirectorySort::MOST_DIVISIVE->value]),
        };
    }
}
