<?php

namespace App\Filament\Resources\CrateIcons\Schemas;

use App\Models\CrateIcon;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;

class CrateIconForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('icon')
                    ->required()
                    ->maxLength(255)
                    ->unique()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! CrateIcon::canDraw($value)) {
                            $fail('Use the name of an icon the app has, such as musical-note.');
                        }
                    })
                    ->live(debounce: 500)
                    ->prefix(fn (Get $get): ?View => CrateIcon::canDraw($get('icon')) ? view('filament.crate-icon', ['icon' => $get('icon')]) : null)
                    ->helperText('A Heroicons name, or a Lucide one imported with php artisan flux:icon. The preview shows once the app has it.'),
                Toggle::make('is_pro')
                    ->label('Pro only')
                    ->helperText('Shown locked to free accounts. A crate already using it keeps it.'),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('Off hides it from the icon picker. A crate already using it keeps it.')
                    ->default(true),
            ]);
    }
}
