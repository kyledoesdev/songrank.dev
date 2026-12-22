<?php

namespace App\Livewire\Blog;

use App\Models\BlogPost;
use App\Seo\BlogPostPage;
use Livewire\Component;

class BlogPostShow extends Component
{
    public BlogPost $post;

    public function mount(string $slug): void
    {
        $this->post = BlogPost::query()->with('user')->where('slug', $slug)->firstOrFail();

        abort_unless($this->post->canBeSeen(), 404);

        (new BlogPostPage)->handle($this->post);
    }

    public function render()
    {
        return view('livewire.blog.blog-post-show', [
            'sections' => $this->post->sections(),
            'older' => $this->post->isLive() ? BlogPost::query()->publishedBefore($this->post) : null,
            'newer' => $this->post->isLive() ? BlogPost::query()->publishedAfter($this->post) : null,
        ]);
    }
}
