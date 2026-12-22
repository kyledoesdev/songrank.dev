<?php

namespace App\Seo;

use App\Models\BlogPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Laravel\Head\Facades\Head;

final class BlogIndexPage
{
    /**
     * @param  LengthAwarePaginator<int, BlogPost>  $posts
     */
    public function handle(LengthAwarePaginator $posts): void
    {
        $title = 'Blog: new features and music ranking ideas';
        $description = 'What is new in SongRank each month, how it gets built, and ideas for ranking the artists, albums and songs you love.';
        $url = route('blog', $posts->onFirstPage() ? [] : ['page' => $posts->currentPage()]);

        Head::title($title);
        Head::description($description);
        Head::canonical($url);
        Head::feed(route('blog.feed'), config('app.name').' Blog', 'atom');

        Head::og(title: $title, description: $description, url: $url);
        Head::twitter(title: $title, description: $description);

        Head::schema([
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            'name' => config('app.name').' Blog',
            'description' => $description,
            'url' => route('blog'),
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('app.name'),
                'url' => config('app.url'),
            ],
            'blogPost' => collect($posts->items())->map(fn (BlogPost $post): array => [
                '@type' => 'BlogPosting',
                'headline' => $post->title,
                'url' => $post->url(),
                'datePublished' => $post->published_at->toIso8601String(),
            ])->all(),
        ]);
    }
}
