<?php

namespace App\Filament\Resources\ApplicationDashboards;

use App\Filament\Resources\ApplicationDashboards\Pages\ManageApplicationDashboards;
use App\Models\ApplicationDashboard;
use BackedEnum;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ApplicationDashboardResource extends Resource
{
    protected static ?string $model = ApplicationDashboard::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?string $navigationLabel = 'App Settings';

    protected static string|UnitEnum|null $navigationGroup = 'System';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General')
                    ->key('general')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('version')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slideshow_speed')
                            ->required()
                            ->numeric()
                            ->minValue(1),
                        Toggle::make('show_environment_badge')
                            ->label('Show local environment badge')
                            ->helperText('Only ever shown on a local copy of the app.'),
                    ]),
                Section::make('Artists')
                    ->key('artists')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('max_artist_releases')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Artists with more releases than this on Spotify are refused when a ranking or tier list loads their discography.'),
                        TextInput::make('min_artist_page_rankings')
                            ->label('Min artist page rankings')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Public, finished rankings an artist needs before their community page is shown in full and listed for search engines.'),
                    ]),
                Section::make('Pages')
                    ->key('pages')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'lg' => 2])
                    ->schema([
                        RichEditor::make('about_page'),
                        RichEditor::make('support_page'),
                    ]),
                Section::make('Search engines')
                    ->key('search-engines')
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('seo_terms')
                            ->helperText('Comma-separated SEO keywords rendered in the meta keywords tag.'),
                        Textarea::make('site_description')
                            ->required()
                            ->minLength(110)
                            ->maxLength(160)
                            ->rows(2)
                            ->helperText('110 to 160 characters. The description search results show for any page without its own, and the one in SongRank\'s Organization data.'),
                        TagsInput::make('organization_profiles')
                            ->label('SongRank profiles')
                            ->placeholder('https://...')
                            ->nestedRecursiveRules(['url', 'max:255'])
                            ->helperText('Full links to profiles SongRank itself owns, like its X or Instagram. Search engines read them as the same entity as this site. Aim for at least 3.'),
                        TagsInput::make('founder_profiles')
                            ->label('Founder profiles')
                            ->placeholder('https://...')
                            ->nestedRecursiveRules(['url', 'max:255'])
                            ->helperText('Full links to your own personal profiles. They sit on the founder, not on SongRank.'),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageApplicationDashboards::route('/'),
        ];
    }
}
