<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPostView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'blog_post_id',
        'visitor_hash',
        'viewed_on',
    ];
}
