<?php

namespace App\Livewire\Blog;

use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use App\Models\BlogSettings;
use App\Seo\BlogIndexPage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BlogIndex extends Component
{
    use WithPagination;

    #[Url(nullable: true)]
    public ?BlogPostType $type = null;

    public function mount(): void
    {
        (new BlogIndexPage)->handle($this->posts);
    }

    #[Computed]
    public function posts(): LengthAwarePaginator
    {
        return BlogPost::query()
            ->forBlogIndex($this->type)
            ->paginate(BlogSettings::current()->posts_per_page);
    }

    public function render()
    {
        return view('livewire.blog.blog-index');
    }
}
