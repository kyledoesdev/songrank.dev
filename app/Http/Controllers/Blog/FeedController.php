<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    public function __invoke(): Response
    {
        return response()
            ->view('blog.feed', ['posts' => BlogPost::query()->forFeed()->get()])
            ->header('Content-Type', 'application/atom+xml; charset=UTF-8');
    }
}
