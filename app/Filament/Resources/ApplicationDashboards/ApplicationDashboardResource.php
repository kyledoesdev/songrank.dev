<?php

namespace App\Filament\Resources\ApplicationDashboards;

use App\Filament\Concerns\HasCachedNavigationBadge;
use App\Filament\Resources\ApplicationDashboards\Pages\ManageApplicationDashboards;
use App\Models\ApplicationDashboard;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ApplicationDashboardResource extends Resource
{
    use HasCachedNavigationBadge;

    protected static ?string $model = ApplicationDashboard::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?string $navigationLabel = 'App Settings';

    protected static string|UnitEnum|null $navigationGroup = 'System';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                RichEditor::make('about_page')->columnSpanFull(),
                RichEditor::make('support_page')->columnSpanFull(),
                TextInput::make('version')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slideshow_speed')
                    ->required()
                    ->numeric()
                    ->minValue(1),
                TextInput::make('max_artist_releases')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->helperText('Artists with more releases than this on Spotify are refused when a ranking or tier list loads their discography.'),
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('about_page')
                    ->limit(25),
                TextColumn::make('support_page')
                    ->limit(25),
                TextColumn::make('version')
                    ->searchable(),
                TextColumn::make('slideshow_speed')
                    ->searchable(),
                TextColumn::make('max_artist_releases')
                    ->numeric(),
                TextColumn::make('seo_terms')
                    ->limit(40),
                TextColumn::make('created_at')
                    ->dateTime('M j, Y g:i A', Auth::user()->timezone)
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->dateTime('M j, Y g:i A', Auth::user()->timezone)
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageApplicationDashboards::route('/'),
        ];
    }
}
