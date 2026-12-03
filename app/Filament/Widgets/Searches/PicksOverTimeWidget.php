<?php

namespace App\Filament\Widgets\Searches;

use App\Enums\CrateEntityType;
use App\Filament\Concerns\HasDateFilters;
use App\Models\SearchPick;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;

class PicksOverTimeWidget extends ChartWidget
{
    use HasDateFilters;

    private const array COLORS = [
        'ranking' => '#c084fc',
        'tierlist' => '#86efac',
        'review' => '#fbbf24',
    ];

    protected ?string $heading = 'Search Picks';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $trendConfig = $this->getTrendConfig();

        return [
            'datasets' => collect(CrateEntityType::cases())->map(fn (CrateEntityType $domain) => [
                'label' => $domain->label(),
                'data' => Trend::query(SearchPick::query()->where('domain', $domain))
                    ->between(start: $trendConfig['start'], end: $trendConfig['end'])
                    ->{$trendConfig['period']}()
                    ->count()
                    ->map(fn (TrendValue $value) => $value->aggregate),
                'borderColor' => self::COLORS[$domain->value],
            ])->all(),
            'labels' => $trendConfig['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
