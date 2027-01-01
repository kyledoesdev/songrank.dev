<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class UserStatsWidget extends StatsOverviewWidget
{
    public const int LISTED = 100;

    protected ?string $heading = 'User Stats';

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 2;

    protected function getStats(): array
    {
        $monthStart = now()->tz(Auth::user()->timezone)->startOfMonth()->tz(config('app.timezone'));

        return [
            Stat::make('Total Users', short_number(User::query()->count()))
                ->description($this->popover(
                    count: User::query()->where('created_at', '>=', $monthStart)->count(),
                    text: 'new this month',
                    title: 'Newest signups',
                    users: $this->newestSignups(),
                    dateColumn: 'created_at',
                ))
                ->descriptionIcon(Heroicon::UserPlus)
                ->color('primary'),
            Stat::make('Deleted Users', short_number(User::onlyTrashed()->count()))
                ->description($this->popover(
                    count: User::onlyTrashed()->where('deleted_at', '>=', $monthStart)->count(),
                    text: 'deleted this month',
                    title: 'Latest deletions',
                    users: $this->latestDeletions(),
                    dateColumn: 'deleted_at',
                ))
                ->descriptionIcon(Heroicon::UserMinus)
                ->color('gray'),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    public function newestSignups(): Collection
    {
        return User::query()->forAdminPopover('created_at', self::LISTED)->get();
    }

    /**
     * @return Collection<int, User>
     */
    public function latestDeletions(): Collection
    {
        return User::onlyTrashed()->forAdminPopover('deleted_at', self::LISTED)->get();
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function popover(int $count, string $text, string $title, Collection $users, string $dateColumn): View
    {
        return view('filament.widgets.user-popover', [
            'count' => $count,
            'text' => $text,
            'title' => $title,
            'users' => $users,
            'dateColumn' => $dateColumn,
            'timezone' => Auth::user()->timezone,
        ]);
    }
}
