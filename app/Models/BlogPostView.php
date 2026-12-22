<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class BlogPostView extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $fillable = [
        'blog_post_id',
        'visitor_hash',
        'viewed_on',
    ];

    public function prunable(): Builder
    {
        return static::query()->where('viewed_on', '<', today()->subDays(config('blog.views.keep_days'))->toDateString());
    }
}
