<?php

namespace App\QueryBuilders;

use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use App\Models\BlogSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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
            ->newestFirst();
    }

    public function forFeed(): static
    {
        return $this->newQuery()
            ->live()
            ->newestFirst()
            ->limit(BlogSettings::current()->feed_posts);
    }

    public function forSitemap(): static
    {
        return $this->newQuery()
            ->without('user')
            ->live()
            ->select('id', 'slug', 'updated_at')
            ->newestFirst();
    }

    /**
     * The next post and the previous one, newest first. At either end of the
     * blog, where one is missing, a second post from the other side fills in.
     *
     * @return Collection<int, BlogPost>
     */
    public function publishedAround(BlogPost $post): Collection
    {
        $newer = $this->clone()
            ->live()
            ->where('published_at', '>', $post->published_at)
            ->orderBy('published_at')
            ->limit(2)
            ->get();

        $older = $this->clone()
            ->live()
            ->where('published_at', '<', $post->published_at)
            ->newestFirst()
            ->limit(2)
            ->get();

        return $newer->take($older->isEmpty() ? 2 : 1)
            ->reverse()
            ->concat($older->take($newer->isEmpty() ? 2 : 1))
            ->values();
    }
}
