<?php

namespace App\Http\Controllers\Blog;

use App\Actions\Blog\RecordPostView;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PostViewController extends Controller
{
    public function __invoke(string $slug, Request $request, RecordPostView $recordView): Response
    {
        $post = BlogPost::query()->live()->where('slug', $slug)->firstOrFail();

        if (! $request->user()?->is_dev) {
            $recordView->handle($post, $request);
        }

        return response()->noContent();
    }
}
