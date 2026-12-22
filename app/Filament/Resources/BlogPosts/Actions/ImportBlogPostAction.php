<?php

namespace App\Filament\Resources\BlogPosts\Actions;

use App\Actions\Blog\ImportBlogPost;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ImportBlogPostAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'import';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Import')
            ->icon(Heroicon::ArrowUpTray)
            ->color('gray')
            ->modalDescription('Upload a post.md and every image it uses. It lands here as a draft.')
            ->modalSubmitActionLabel('Import draft')
            ->schema([
                FileUpload::make('post')
                    ->label('Markdown file')
                    ->required()
                    ->storeFiles(false)
                    ->acceptedFileTypes(['text/markdown', 'text/x-markdown', 'text/plain'])
                    ->mimeTypeMap(['md' => 'text/markdown'])
                    ->maxSize(1024),
                FileUpload::make('images')
                    ->multiple()
                    ->storeFiles(false)
                    ->acceptedFileTypes(['image/webp', 'image/png', 'image/jpeg', 'image/gif'])
                    ->maxSize(4096)
                    ->maxFiles(30),
            ])
            ->action($this->import(...));
    }

    /**
     * @param  array{post: mixed, images: array<int, mixed>}  $data
     */
    private function import(array $data): void
    {
        try {
            $post = (new ImportBlogPost)->handle(Auth::user(), $data['post']->get(), $data['images'] ?? []);
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title("That post can't be imported")
                ->body(implode(' ', $exception->validator->errors()->all()))
                ->persistent()
                ->send();

            $this->halt();
        }

        $this->redirect(BlogPostResource::getUrl('edit', ['record' => $post]));
    }
}
