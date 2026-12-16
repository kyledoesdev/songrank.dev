<?php

namespace App\Enums\Artists;

use Illuminate\Support\Carbon;

enum RankingsInterval: string
{
    case MONTH = 'month';
    case QUARTER = 'quarter';
    case YEAR = 'year';

    public function label(): string
    {
        return match ($this) {
            self::MONTH => 'Month',
            self::QUARTER => 'Quarter',
            self::YEAR => 'Year',
        };
    }

    /**
     * The short axis label for the period a month falls in.
     */
    public function axisLabel(Carbon $month): string
    {
        return match ($this) {
            self::MONTH => $month->format('M y'),
            self::QUARTER => "Q{$month->quarter} ".$month->format('y'),
            self::YEAR => $month->format('Y'),
        };
    }

    /**
     * The tooltip heading for the period a month falls in.
     */
    public function heading(Carbon $month): string
    {
        return match ($this) {
            self::MONTH => $month->format('F Y'),
            self::QUARTER => "Q{$month->quarter} ".$month->format('Y'),
            self::YEAR => $month->format('Y'),
        };
    }

    /**
     * How many axis labels to draw. Months label each quarter; quarters and years label every point.
     */
    public function tickCount(int $points): int
    {
        return $this === self::MONTH ? (int) ceil($points / 3) : $points;
    }

    public function drawsBars(): bool
    {
        return $this !== self::MONTH;
    }
}
