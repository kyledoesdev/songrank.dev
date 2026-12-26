<?php

namespace App\Observers;

use App\Actions\Blog\RenderPostBody;
use App\Models\BlogPost;

class BlogPostObserver
{
    public function saving(BlogPost $post): void
    {
        if ($post->isDirty('body')) {
            $post->body_html = (new RenderPostBody)->handle($post->body);
        }
    }
}
