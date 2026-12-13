<?php

namespace App\Filament\Widgets;

use App\Filament\Actions\SetHeyCatchEnabled;
use App\Models\ApplicationDashboard;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;

class HeyCatchWidget extends Widget implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.widgets.heycatch-widget';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isDiscovered = false;

    /** @var array{enabled?: bool} */
    public array $data = [];

    public function mount(): void
    {
        $this->form->fill(['enabled' => ApplicationDashboard::heycatchEnabled()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('enabled')
                    ->label('HeyCatch tracking')
                    ->helperText('Loads the tracking script on every page and reports Pro purchases. Switching it off takes effect on the next page load.')
                    ->live()
                    ->afterStateUpdated(fn (bool $state) => $this->setEnabled($state)),
            ])
            ->statePath('data');
    }

    private function setEnabled(bool $enabled): void
    {
        (new SetHeyCatchEnabled)->handle($enabled);

        Notification::make()
            ->title($enabled ? 'HeyCatch switched on' : 'HeyCatch switched off')
            ->success()
            ->send();
    }
}
