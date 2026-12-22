<?php

namespace App\QueryBuilders;

use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Builder;

class BlogPostQueryBuilder extends Builder
{
    public function live(): static
    {
        return $this->where('published_at', '<=', now());
    }

    public function ofType(BlogPostType $type): static
    {
        return $this->where('type', $type);
    }

    public function newestFirst(): static
    {
        return $this->orderByDesc('published_at')->orderByDesc('id');
    }

    public function forBlogIndex(?BlogPostType $type = null): static
    {
        return $this->newQuery()
            ->live()
            ->when($type, fn (Builder $query, BlogPostType $type) => $query->ofType($type))
            ->with('user')
            ->newestFirst();
    }

    public function forFeed(): static
    {
        return $this->newQuery()
            ->live()
            ->with('user')
            ->newestFirst()
            ->limit(config('blog.feed_posts'));
    }

    public function forSitemap(): static
    {
        return $this->newQuery()
            ->live()
            ->select('id', 'slug', 'updated_at')
            ->newestFirst();
    }

    public function publishedBefore(BlogPost $post): ?BlogPost
    {
        return $this->newQuery()
            ->live()
            ->where('published_at', '<', $post->published_at)
            ->newestFirst()
            ->first();
    }

    public function publishedAfter(BlogPost $post): ?BlogPost
    {
        return $this->newQuery()
            ->live()
            ->where('published_at', '>', $post->published_at)
            ->orderBy('published_at')
            ->first();
    }
}
