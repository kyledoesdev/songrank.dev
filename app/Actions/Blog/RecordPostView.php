<?php

namespace App\Actions\Blog;

use App\Models\BlogPost;
use App\Models\BlogPostView;
use Illuminate\Http\Request;

final class RecordPostView
{
    /**
     * Counts a visitor once a day. The hash is keyed and includes the date, so
     * it can't be traced back to an address or followed from one day to the next.
     */
    public function handle(BlogPost $post, Request $request): void
    {
        if ($this->isBot($request->userAgent())) {
            return;
        }

        $today = today()->toDateString();

        $counted = BlogPostView::query()->insertOrIgnore([
            'blog_post_id' => $post->getKey(),
            'visitor_hash' => hash_hmac('sha256', "{$request->ip()}|{$request->userAgent()}|{$today}", config('app.key')),
            'viewed_on' => $today,
        ]);

        if ($counted) {
            BlogPost::withoutTimestamps(fn () => $post->incrementQuietly('views_count'));
        }
    }

    private function isBot(?string $userAgent): bool
    {
        return blank($userAgent) || preg_match(config('blog.views.bots'), $userAgent) === 1;
    }
}
