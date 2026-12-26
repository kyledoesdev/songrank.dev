<?php

namespace App\Filament\Resources\BlogPosts\Actions;

use App\Models\BlogSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class BlogSettingsAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'settings';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Settings')
            ->icon(Heroicon::Cog6Tooth)
            ->color('gray')
            ->modalHeading('Blog settings')
            ->modalSubmitActionLabel('Save')
            ->fillForm(fn (): array => BlogSettings::current()->attributesToArray())
            ->schema([
                Section::make('Posts')
                    ->columns(3)
                    ->schema([
                        static::numberInput('posts_per_page', max: 60)
                            ->label('Posts per page'),
                        static::numberInput('feed_posts', max: 100)
                            ->label('Posts in the feed'),
                        static::numberInput('words_per_minute', max: 1000)
                            ->label('Words per minute')
                            ->helperText('For the reading time.'),
                    ]),
                Section::make('Views')
                    ->schema([
                        static::numberInput('view_after_seconds', max: 120)
                            ->label('Count a view after')
                            ->suffix('seconds on screen'),
                        TagsInput::make('bots')
                            ->label('Bots')
                            ->placeholder('Add a bot')
                            ->helperText('A visit is skipped when its browser name contains any of these. Capitals don\'t matter.'),
                    ]),
            ])
            ->successNotificationTitle('Blog settings saved')
            ->action(function (array $data): void {
                BlogSettings::query()->firstOrNew()->fill($data)->save();

                $this->success();
            });
    }

    private static function numberInput(string $name, int $max): TextInput
    {
        return TextInput::make($name)
            ->required()
            ->integer()
            ->minValue(1)
            ->maxValue($max);
    }
}
