<?php

namespace App\Seo;

use App\Models\BlogPost;
use Laravel\Head\Facades\Head;

final class BlogPostPage
{
    public function handle(BlogPost $post): void
    {
        $title = $post->seo_title ?: $post->title;
        $description = $post->seo_description ?: $post->excerpt;

        Head::title($title);
        Head::description($description);
        Head::canonical($post->url());

        if (! $post->isLive()) {
            Head::hiddenFromRobots();

            return;
        }

        Head::feed(route('blog.feed'), config('app.name').' Blog', 'atom');
        Head::link('alternate', route('blog.markdown', ['slug' => $post->slug]), ['type' => 'text/markdown']);

        Head::og(type: 'article', title: $title, description: $description, url: $post->url());
        Head::twitter(card: 'summary_large_image', title: $title, description: $description);

        if ($cover = $post->coverUrl()) {
            Head::ogImage($cover, alt: $post->cover_alt);
            Head::twitterImage($cover, alt: $post->cover_alt);
        }

        collect($this->schemas($post, $description))->each(fn (array $schema) => Head::schema($schema));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function schemas(BlogPost $post, string $description): array
    {
        return [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $post->title,
                'description' => $description,
                'url' => $post->url(),
                'mainEntityOfPage' => $post->url(),
                'image' => $post->coverUrl(),
                'datePublished' => $post->published_at->toIso8601String(),
                'dateModified' => $post->updated_at->max($post->published_at)->toIso8601String(),
                'author' => [
                    '@type' => 'Person',
                    'name' => $post->user->name,
                    'url' => route('profile', ['id' => $post->user->spotify_id]),
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => config('app.name'),
                    'url' => config('app.url'),
                    'logo' => asset('images/logo.png'),
                ],
            ], fn ($value) => filled($value)),
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => config('app.name'), 'item' => route('welcome')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => route('blog')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => $post->url()],
                ],
            ],
        ];
    }
}
