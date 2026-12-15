<?php

namespace App\Filament\Resources\ApplicationDashboards\Pages;

use App\Filament\Resources\ApplicationDashboards\ApplicationDashboardResource;
use App\Filament\Widgets\HeyCatchWidget;
use App\Models\ApplicationDashboard;
use Filament\Resources\Pages\EditRecord;

class ManageApplicationDashboards extends EditRecord
{
    protected static string $resource = ApplicationDashboardResource::class;

    /**
     * There is only ever one settings row, so the page opens it without a record in the URL.
     */
    public function mount(int|string|null $record = null): void
    {
        parent::mount($record ?? ApplicationDashboard::query()->firstOrFail()->getKey());
    }

    public function getHeading(): string
    {
        return 'Application Settings';
    }

    public function getTitle(): string
    {
        return 'Application Settings';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            HeyCatchWidget::class,
        ];
    }
}
