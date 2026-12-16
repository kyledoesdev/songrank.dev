<?php

namespace App\Enums\Artists;

use App\Livewire\Artists\AllArtists;
use App\Livewire\Artists\Charts;
use App\Livewire\Artists\Discover;

enum ArtistsTab: string
{
    case DISCOVER = 'discover';
    case ALL = 'all';
    case CHARTS = 'charts';

    public function label(): string
    {
        return match ($this) {
            self::DISCOVER => 'Discover',
            self::ALL => 'All artists',
            self::CHARTS => 'Charts',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::DISCOVER => 'fa-wand-magic-sparkles',
            self::ALL => 'fa-grip',
            self::CHARTS => 'fa-chart-simple',
        };
    }

    /**
     * @return class-string
     */
    public function component(): string
    {
        return match ($this) {
            self::DISCOVER => Discover::class,
            self::ALL => AllArtists::class,
            self::CHARTS => Charts::class,
        };
    }
}
