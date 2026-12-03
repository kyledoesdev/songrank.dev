<?php

namespace App\Filament\Concerns;

use App\Enums\CrateEntityType;
use App\Models\SearchedEntity;
use Carbon\CarbonInterface;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** The most picked search results for one kind of record, for the dashboard's Searches section. */
trait ListsMostSearched
{
    private const array WINDOWS = [
        'week' => 'Last 7 days',
        'month' => 'Last 30 days',
        'year' => 'Last year',
        'all' => 'All time',
    ];

    abstract protected function searchDomain(): CrateEntityType;

    /**
     * The entity types that can be picked while setting up this kind of record.
     *
     * @return list<string>
     */
    abstract protected function entityTypes(): array;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Most searched for '.Str::lower($this->searchDomain()->label()))
            ->query(fn () => SearchedEntity::query()->forMostSearchedWidget($this->searchDomain(), $this->windowStart()))
            ->columns([
                ImageColumn::make('cover')
                    ->label('')
                    ->circular(fn (SearchedEntity $record) => $record->entity_type === 'artist'),
                TextColumn::make('name')
                    ->url(fn (SearchedEntity $record) => $record->spotifyUrl(), shouldOpenInNewTab: true)
                    ->limit(40),
                TextColumn::make('entity_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Str::headline($state)),
                TextColumn::make('picks_count')
                    ->label('Picks')
                    ->numeric(),
                TextColumn::make('release_count')
                    ->label('Releases')
                    ->numeric()
                    ->placeholder('-'),
            ])
            ->filters([
                /* the window shapes the pick count rather than which rows show, so the
                   query reads it in windowStart() and the filter itself does nothing */
                SelectFilter::make('window')
                    ->options(self::WINDOWS)
                    ->default('month')
                    ->selectablePlaceholder(false)
                    ->query(fn (Builder $query) => $query),
                SelectFilter::make('entity_type')
                    ->label('Type')
                    ->options(collect($this->entityTypes())->mapWithKeys(fn (string $type) => [$type => Str::headline($type)])->all()),
            ])
            ->paginated([10]);
    }

    private function windowStart(): ?CarbonInterface
    {
        return match ($this->getTableFilterState('window')['value'] ?? 'month') {
            'week' => now()->subWeek(),
            'month' => now()->subDays(30),
            'year' => now()->subYear(),
            default => null,
        };
    }
}
