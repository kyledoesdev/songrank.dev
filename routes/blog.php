<?php

use App\Http\Controllers\Blog\FeedController;
use App\Http\Controllers\Blog\MarkdownController;
use App\Http\Controllers\Blog\PostViewController;
use App\Livewire\Blog\BlogIndex;
use App\Livewire\Blog\BlogPostShow;
use Illuminate\Support\Facades\Route;

Route::prefix('/blog')->group(function () {
    Route::livewire('/', BlogIndex::class)
        ->name('blog');

    Route::get('/feed', FeedController::class)
        ->name('blog.feed');

    Route::get('/{slug}.md', MarkdownController::class)
        ->where('slug', '[a-z0-9-]+')
        ->name('blog.markdown');

    Route::post('/{slug}/views', PostViewController::class)
        ->middleware('throttle:60,1')
        ->name('blog.views');

    Route::livewire('/{slug}', BlogPostShow::class)
        ->where('slug', '[a-z0-9-]+')
        ->name('blog.post');
});
