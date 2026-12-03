<?php

namespace App\Filament\Widgets\Searches;

use App\Filament\Concerns\HasDateFilters;
use App\Models\SearchedEntity;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * The artists people pick from search most, whatever they were setting up. Each bar
 * carries the artist's picture, and a last bar gathers the artists just behind them,
 * listed as badges in its tooltip. Both are drawn by resources/js/filament/chart-bar-images.js.
 */
class MostSearchedArtistsWidget extends ChartWidget
{
    use HasDateFilters;

    public const int SHOWN = 15;

    public const int REST = 25;

    private const string BAR_COLOR = '#c084fc';

    private const string REST_COLOR = '#cbd5e1';

    protected ?string $heading = 'Most Searched Artists';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '360px';

    protected function getData(): array
    {
        $trendConfig = $this->getTrendConfig();

        $artists = SearchedEntity::query()
            ->forMostSearchedArtistsWidget($trendConfig['start'], $trendConfig['end'])
            ->limit(self::SHOWN + self::REST)
            ->get();

        $shown = $artists->take(self::SHOWN);
        $rest = $artists->slice(self::SHOWN)->values();

        $bars = $shown->map(fn (SearchedEntity $artist) => [
            'label' => $artist->name(),
            'value' => $artist->picks_count,
            'image' => $artist->cover(),
            'details' => array_values(array_filter([
                $this->searches($artist->picks_count),
                is_null($artist->release_count) ? null : Number::format($artist->release_count).' releases on Spotify',
            ])),
            'badges' => null,
            'color' => self::BAR_COLOR,
        ]);

        if ($rest->isNotEmpty()) {
            $bars->push($this->restBar($rest));
        }

        return [
            'datasets' => [
                [
                    'label' => 'Searches',
                    'data' => $bars->pluck('value')->all(),
                    'images' => $bars->pluck('image')->all(),
                    'details' => $bars->pluck('details')->all(),
                    'badges' => $bars->pluck('badges')->all(),
                    'backgroundColor' => $bars->pluck('color')->all(),
                ],
            ],
            'labels' => $bars->pluck('label')->all(),
        ];
    }

    /**
     * Stands as tall as the busiest artist it holds, so it trails off from the bars
     * before it rather than towering over them with their sum.
     *
     * @param  Collection<int, SearchedEntity>  $rest
     * @return array<string, mixed>
     */
    private function restBar(Collection $rest): array
    {
        return [
            'label' => 'The rest',
            'value' => $rest->first()->picks_count,
            'image' => null,
            'details' => [$this->searches($rest->sum('picks_count')).' across the next '.$rest->count().' artists'],
            'badges' => $rest->map(fn (SearchedEntity $artist) => [
                'name' => $artist->name(),
                'image' => $artist->cover(),
                'value' => Number::format($artist->picks_count),
            ])->all(),
            'color' => self::REST_COLOR,
        ];
    }

    private function searches(int $count): string
    {
        return Number::format($count).' '.str('search')->plural($count);
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                layout: { padding: { top: 48 } },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false, external: (context) => window.barImagesTooltip(context) },
                },
                scales: { y: { ticks: { precision: 0 } } },
            }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
