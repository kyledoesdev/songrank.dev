<?php

namespace App\Filament\Resources\BlogPosts\Pages;

use App\Filament\Resources\BlogPosts\Actions\BlogSettingsAction;
use App\Filament\Resources\BlogPosts\Actions\ImportBlogPostAction;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBlogPosts extends ListRecords
{
    protected static string $resource = BlogPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BlogSettingsAction::make(),
            ImportBlogPostAction::make(),
            CreateAction::make(),
        ];
    }
}
