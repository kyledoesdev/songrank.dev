<?php

namespace App\Filament\Concerns;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/** A doughnut with its numbers in a scrolling list, in place of a legend that would crowd out the chart. */
trait HasBreakdownList
{
    public const int SLICES = 12;

    public const int LISTED = 250;

    private const string REST_COLOR = '#cbd5e1';

    protected string $view = 'filament.widgets.expandable-chart';

    protected ?string $maxHeight = '240px';

    /**
     * Users by label, the most first.
     *
     * @return Collection<string, int>
     */
    abstract protected function getBreakdown(): Collection;

    abstract protected function getSliceColor(string $label, int $position): string;

    public function getChartAssistiveContent(): View
    {
        $breakdown = $this->breakdown();
        $listed = $breakdown->take(self::LISTED);
        $colors = $this->colorsFor($listed);
        $total = $breakdown->sum();

        return view('filament.widgets.breakdown-list', [
            'rows' => $listed->keys()->map(fn (string $label, int $position): array => [
                'label' => $label,
                'users' => Number::format($listed[$label]),
                'share' => Number::percentage($listed[$label] / $total * 100, maxPrecision: 1),
                'color' => $colors[$position],
            ]),
            'unlisted' => $breakdown->count() - $listed->count(),
        ]);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $slices = $this->slices();

        return [
            'datasets' => [
                [
                    'label' => 'Users',
                    'data' => $slices->values()->all(),
                    'backgroundColor' => $this->colorsFor($slices)->all(),
                ],
            ],
            'labels' => $slices->keys()->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'x' => ['display' => false],
                'y' => ['display' => false],
            ],
        ];
    }

    /**
     * @return Collection<string, int>
     */
    private function breakdown(): Collection
    {
        return once(fn (): Collection => $this->getBreakdown());
    }

    /**
     * @return Collection<string, int>
     */
    private function slices(): Collection
    {
        $rest = $this->breakdown()->skip(self::SLICES)->sum();

        return $this->breakdown()
            ->take(self::SLICES)
            ->when($rest > 0, fn (Collection $slices): Collection => $slices->put('Everything else', $rest));
    }

    /**
     * @param  Collection<string, int>  $entries
     * @return Collection<int, string>
     */
    private function colorsFor(Collection $entries): Collection
    {
        return $entries->keys()->map(fn (string $label, int $position): string => $position < self::SLICES
            ? $this->getSliceColor($label, $position)
            : self::REST_COLOR);
    }
}
