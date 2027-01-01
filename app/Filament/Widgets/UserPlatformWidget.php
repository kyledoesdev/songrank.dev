<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasBreakdownList;
use App\Models\User;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class UserPlatformWidget extends ChartWidget
{
    use HasBreakdownList;

    protected ?string $heading = 'User Platforms';

    protected ?string $pollingInterval = null;

    /** iOS reports no platform client hint, so those users are read off the user agent instead. */
    protected function getBreakdown(): Collection
    {
        $iphones = User::query()
            ->where('user_agent', 'like', '%iPhone%')
            ->count();

        return User::query()
            ->whereNotNull('user_platform')
            ->where('user_platform', '!=', '')
            ->where(fn (Builder $query) => $query
                ->whereNull('user_agent')
                ->orWhere('user_agent', 'not like', '%iPhone%'))
            ->pluck('user_platform')
            ->map(fn (string $platform) => Str::of($platform)->trim('"')->lower()->toString())
            ->filter()
            ->countBy(fn (string $platform) => $this->formatLabel($platform))
            ->when($iphones > 0, fn (Collection $platforms) => $platforms->put('iPhone', $iphones))
            ->sortDesc();
    }

    protected function getSliceColor(string $label, int $position): string
    {
        return match ($label) {
            'iPhone' => '#f4f4f5',
            'macOS' => '#7dd3fc',
            'Android' => '#a3e635',
            'Windows' => '#2dd4bf',
            'Linux' => '#facc15',
            'Chrome OS' => '#fb923c',
            default => '#a1a1aa',
        };
    }

    protected function formatLabel(string $platform): string
    {
        return match ($platform) {
            'iphone' => 'iPhone',
            'macos' => 'macOS',
            'android' => 'Android',
            'windows' => 'Windows',
            'linux' => 'Linux',
            'chrome os', 'chromeos' => 'Chrome OS',
            default => ucfirst($platform),
        };
    }
}
