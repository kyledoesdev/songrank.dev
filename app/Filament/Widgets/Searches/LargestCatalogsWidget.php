<?php

namespace App\Filament\Widgets\Searches;

use App\Models\ApplicationDashboard;
use App\Models\SearchedEntity;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Artists by how much a discography load has to walk, with how often they are picked.
 * Big and popular together is the shortlist for caching; red is past the release cap.
 */
class LargestCatalogsWidget extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->heading('Largest catalogs')
            ->query(fn () => SearchedEntity::query()->forLargestCatalogsWidget())
            ->columns([
                ImageColumn::make('cover')
                    ->label('')
                    ->circular(),
                TextColumn::make('name')
                    ->url(fn (SearchedEntity $record) => $record->spotifyUrl(), shouldOpenInNewTab: true)
                    ->limit(40),
                TextColumn::make('release_count')
                    ->label('Releases')
                    ->numeric()
                    ->badge()
                    ->color(fn (int $state) => $state > ApplicationDashboard::maxArtistReleases() ? 'danger' : 'gray'),
                TextColumn::make('picks_count')
                    ->label('Picks')
                    ->numeric(),
                TextColumn::make('updated_at')
                    ->label('Last checked')
                    ->since(),
            ])
            ->paginated([10]);
    }
}
