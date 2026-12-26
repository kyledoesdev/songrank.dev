<?php

namespace App\Models;

use App\Contracts\Commentable;
use App\Enums\Blog\BlogPostStatus;
use App\Enums\Blog\BlogPostType;
use App\Observers\BlogPostObserver;
use App\QueryBuilders\BlogPostQueryBuilder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Comments\Models\Concerns\HasComments;

#[ObservedBy(BlogPostObserver::class)]
#[UseEloquentBuilder(BlogPostQueryBuilder::class)]
class BlogPost extends Model implements Commentable
{
    use HasComments;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'slug',
        'version',
        'excerpt',
        'body',
        'cover_path',
        'cover_alt',
        'seo_title',
        'seo_description',
        'comments_enabled',
        'published_at',
    ];

    protected $with = ['user'];

    protected $attributes = [
        'comments_enabled' => true,
        'views_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => BlogPostType::class,
            'comments_enabled' => 'boolean',
            'views_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(config('blog.disk'));
    }

    /**
     * "feed" is taken by the feed's own address.
     *
     * @return list<string>
     */
    public static function slugRules(): array
    {
        return ['string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'not_in:feed'];
    }

    /** Worked out from the publish date, so a scheduled post goes live by itself. */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): BlogPostStatus => BlogPostStatus::fromPublishDate($this->published_at));
    }

    /* Relationships */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(BlogPostView::class);
    }

    /* Methods */

    public function isLive(): bool
    {
        return $this->status === BlogPostStatus::LIVE;
    }

    public function canBeSeen(): bool
    {
        return $this->isLive() || Auth::user()?->is_dev;
    }

    public function url(): string
    {
        return route('blog.post', ['slug' => $this->slug]);
    }

    public function coverUrl(): ?string
    {
        return filled($this->cover_path) ? self::disk()->url($this->cover_path) : null;
    }

    public function readingMinutes(): int
    {
        return max(1, (int) round(Str::wordCount(strip_tags($this->body_html)) / BlogSettings::current()->words_per_minute));
    }

    /**
     * The post's top level headings, for its table of contents.
     *
     * @return Collection<int, array{id: string, title: string}>
     */
    public function sections(): Collection
    {
        preg_match_all('/<h2 id="([^"]+)">(.*?)<\/h2>/s', $this->body_html, $headings, PREG_SET_ORDER);

        return collect($headings)->map(fn (array $heading): array => [
            'id' => $heading[1],
            'title' => html_entity_decode(strip_tags($heading[2]), ENT_QUOTES | ENT_HTML5),
        ]);
    }

    /* Contracts */

    public function commentableName(): string
    {
        return $this->title;
    }

    public function commentUrl(): string
    {
        return $this->url();
    }
}
