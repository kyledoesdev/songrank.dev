<?php

namespace App\Filament\Resources\Comments\Tables;

use App\Contracts\Commentable;
use App\Models\BlogPost;
use App\Models\Comment;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\Tierlist;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;

class CommentsTable
{
    public const int SHOWN_CHARACTERS = 80;

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('commentator.name')
                    ->label('User Name')
                    ->icon(Heroicon::User)
                    ->searchable()
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy(
                        User::query()->select('name')->whereColumn('users.id', 'comments.commentator_id'),
                        $direction,
                    )),
                TextColumn::make('commentable.name')
                    ->label('Commented On')
                    ->state(fn (Comment $record): ?string => $record->commentable instanceof Commentable ? $record->commentable->commentableName() : null)
                    ->placeholder('Reply'),
                TextColumn::make('text')
                    ->label('Comment')
                    ->state(fn (Comment $record): string => self::plainText($record))
                    ->limit(self::SHOWN_CHARACTERS)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen($column->getState()) > $column->getCharacterLimit() ? $column->getState() : null)
                    ->searchable(['original_text']),
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('M j, Y g:i A', Auth::user()->timezone)
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime('M j, Y g:i A', Auth::user()->timezone)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('commentable_type')
                    ->label('Commented On')
                    ->options([
                        Ranking::class => 'Rankings',
                        Tierlist::class => 'Tier lists',
                        Review::class => 'Reviews',
                        BlogPost::class => 'Blog posts',
                        Comment::class => 'Replies',
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('viewOnSite')
                        ->label('View on site')
                        ->icon(Heroicon::ArrowTopRightOnSquare)
                        ->url(fn (Comment $record): string => $record->commentUrl(), shouldOpenInNewTab: true)
                        ->visible(fn (Comment $record): bool => filled($record->topLevel()->commentable)),
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Without its markup, so cutting it short can't leave a tag open. */
    private static function plainText(Comment $comment): string
    {
        return Str::of($comment->text)
            ->replaceMatches('/<br\s*\/?>|<\/(p|li|blockquote)>/i', ' ')
            ->stripTags()
            ->pipe(fn (Stringable $text): string => html_entity_decode($text, ENT_QUOTES | ENT_HTML5))
            ->squish()
            ->toString();
    }
}
