<?php

namespace App\Filament\Resources\BlogPosts\Tables;

use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class BlogPostTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->limit(60)
                    ->description(fn (BlogPost $record): string => "/blog/{$record->slug}"),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (BlogPostType $state): string => $state->label())
                    ->color(fn (BlogPostType $state): string => $state->filamentColor()),
                TextColumn::make('version')
                    ->sortable()
                    ->placeholder('None'),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (BlogPost $record): string => $record->statusLabel())
                    ->color(fn (BlogPost $record): string => match (true) {
                        $record->isLive() => 'success',
                        $record->isScheduled() => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('views_count')
                    ->label('Views')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('comments_count')
                    ->label('Comments')
                    ->counts('comments')
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime('M j, Y g:i A', Auth::user()->timezone)
                    ->placeholder('Not yet')
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->options(collect(BlogPostType::cases())->mapWithKeys(fn (BlogPostType $type) => [$type->value => $type->label()])),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('viewOnSite')
                    ->label(fn (BlogPost $record): string => $record->isLive() ? 'View' : 'Preview')
                    ->icon(Heroicon::ArrowTopRightOnSquare)
                    ->url(fn (BlogPost $record): string => $record->url(), shouldOpenInNewTab: true)
                    ->hidden(fn (BlogPost $record): bool => $record->trashed()),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
