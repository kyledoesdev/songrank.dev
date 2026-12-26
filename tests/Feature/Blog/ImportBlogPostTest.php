<?php

use App\Actions\Blog\ImportBlogPost;
use App\Enums\Blog\BlogPostType;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake(config('blog.disk'));
});

describe('importing a post', function () {
    it('makes a draft and puts its images in place', function () {
        $author = User::factory()->createOne();

        $post = importBlogMarkdown(
            blogMarkdown(body: 'Look: ![The board](images/Board.png)'),
            [UploadedFile::fake()->image('cover.png', 1200, 630), UploadedFile::fake()->image('Board.png', 800, 400)],
            $author,
        );

        Storage::disk(config('blog.disk'))->assertExists(['blog/my-post/cover.png', 'blog/my-post/board.png']);

        expect($post->fresh())
            ->published_at->toBeNull()
            ->type->toBe(BlogPostType::RELEASE)
            ->version->toBe('2026.10')
            ->user_id->toBe($author->getKey())
            ->cover_path->toBe('blog/my-post/cover.png')
            ->body->toContain(BlogPost::disk()->url('blog/my-post/board.png'))
            ->body_html->toContain('width="800"');
    });

    it('replaces a draft with the same slug', function () {
        $draft = BlogPost::factory()->create(['slug' => 'my-post']);

        $post = importBlogMarkdown(blogMarkdown(body: 'Second try'), [UploadedFile::fake()->image('cover.png')]);

        expect($post->getKey())->toBe($draft->getKey())
            ->and(BlogPost::query()->sole()->body)->toBe('Second try');
    });

    it('leaves live and deleted posts alone', function (string $state) {
        $existing = BlogPost::factory()->live()->create(['slug' => 'my-post']);

        if ($state === 'deleted') {
            $existing->delete();
        }

        expect(fn () => importBlogMarkdown(blogMarkdown(), [UploadedFile::fake()->image('cover.png')]))
            ->toThrow(ValidationException::class);

        expect(BlogPost::withTrashed()->sole()->body)->toBe($existing->body);
    })->with(['live', 'deleted']);

    it('refuses a file it cannot publish properly', function (string $markdown) {
        expect(fn () => importBlogMarkdown($markdown, [UploadedFile::fake()->image('cover.png')]))
            ->toThrow(ValidationException::class);

        expect(BlogPost::query()->count())->toBe(0)
            ->and(Storage::disk(config('blog.disk'))->allFiles())->toBe([]);
    })->with([
        'missing image' => fn () => blogMarkdown(body: '![Alt](nowhere.png)'),
        'missing alt text' => fn () => blogMarkdown(body: '![](cover.png)'),
        'no front matter' => fn () => 'Just some text',
        'unquoted version' => fn () => str_replace('"2026.10"', '2026.10', blogMarkdown()),
        'reserved slug' => fn () => str_replace('my-post', 'feed', blogMarkdown()),
        'broken YAML' => fn () => "---\ntitle: [oops\n---\n\nBody",
    ]);
});

function blogMarkdown(string $body = 'Hello'): string
{
    return <<<MD
        ---
        title: My post
        slug: my-post
        type: release
        version: "2026.10"
        excerpt: What changed.
        cover: cover.png
        cover_alt: The new board
        ---

        {$body}
        MD;
}

function importBlogMarkdown(string $markdown, array $images = [], ?User $author = null): BlogPost
{
    return (new ImportBlogPost)->handle($author ?? User::factory()->createOne(), $markdown, $images);
}
