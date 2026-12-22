<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Response;

/** The post as plain Markdown, for feed readers and AI tools that would rather not parse the page. */
class MarkdownController extends Controller
{
    public function __invoke(string $slug): Response
    {
        $post = BlogPost::query()->live()->where('slug', $slug)->firstOrFail();

        return response("# {$post->title}\n\n{$post->body}\n", 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Link' => "<{$post->url()}>; rel=\"canonical\"",
        ]);
    }
}
