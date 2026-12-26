<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'xl' => 3])
            ->components([
                Grid::make(1)
                    ->columnSpan(['xl' => 2])
                    ->schema([static::postSection()]),
                Grid::make(1)
                    ->schema([
                        static::publishingSection(),
                        static::coverSection(),
                        static::searchSection(),
                    ]),
            ]);
    }

    private static function postSection(): Section
    {
        return Section::make('Post')
            ->schema([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, ?BlogPost $record, Get $get, Set $set): void {
                        if (is_null($record) && blank($get('slug'))) {
                            $set('slug', Str::slug($state ?? ''));
                        }
                    }),
                TextInput::make('slug')
                    ->required()
                    ->rules(BlogPost::slugRules())
                    ->unique()
                    ->prefix('/blog/')
                    ->disabled(fn (?BlogPost $record): bool => $record?->isLive() ?? false)
                    ->helperText('Locked once the post is live, so links to it keep working.'),
                Textarea::make('excerpt')
                    ->required()
                    ->maxLength(300)
                    ->rows(2)
                    ->helperText('Shown on the blog page, in the feed and in search results.'),
                MarkdownEditor::make('body')
                    ->required()
                    ->fileAttachmentsDisk(config('blog.disk'))
                    ->fileAttachmentsDirectory('blog/uploads')
                    ->minHeight('30rem'),
            ]);
    }

    private static function publishingSection(): Section
    {
        return Section::make('Publishing')
            ->schema([
                Select::make('type')
                    ->options(collect(BlogPostType::cases())->mapWithKeys(fn (BlogPostType $type) => [$type->value => $type->label()]))
                    ->default(BlogPostType::ARTICLE->value)
                    ->required(),
                TextInput::make('version')
                    ->maxLength(20)
                    ->placeholder(now()->format('Y.m'))
                    ->visibleJs(<<<'JS'
                        $get('type') === 'release'
                        JS),
                DateTimePicker::make('published_at')
                    ->label('Publish at')
                    ->timezone(Auth::user()->timezone)
                    ->seconds(false)
                    ->helperText('Empty keeps it a draft. A future date schedules it.'),
                Toggle::make('comments_enabled')
                    ->default(true),
            ]);
    }

    private static function coverSection(): Section
    {
        return Section::make('Cover')
            ->schema([
                FileUpload::make('cover_path')
                    ->hiddenLabel()
                    ->image()
                    ->disk(config('blog.disk'))
                    ->directory('blog/covers')
                    ->visibility('public')
                    ->maxSize(4096)
                    ->helperText('Also the picture on shared links. 1200 by 630 fits best.'),
                TextInput::make('cover_alt')
                    ->label('Alt text')
                    ->maxLength(255)
                    ->requiredWith('cover_path'),
            ]);
    }

    private static function searchSection(): Section
    {
        return Section::make('Search engines')
            ->collapsed()
            ->schema([
                TextInput::make('seo_title')
                    ->label('Title')
                    ->maxLength(255)
                    ->helperText('Falls back to the post title.'),
                Textarea::make('seo_description')
                    ->label('Description')
                    ->maxLength(300)
                    ->helperText('Falls back to the excerpt.'),
            ]);
    }
}
