<?php

use App\Models\BlogPost;
use App\Models\BlogPostView;
use App\Models\User;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;
use function Pest\Laravel\withHeaders;

const READER_BROWSER = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/140.0 Safari/537.36';

describe('counting views', function () {
    it('counts a visitor once a day', function () {
        $post = BlogPost::factory()->live()->create();
        $updatedAt = $post->fresh()->updated_at;

        travel(1)->hours();
        viewBlogPost($post)->assertNoContent();
        viewBlogPost($post);

        expect($post->fresh()->views_count)->toBe(1)
            ->and($post->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();

        travel(1)->days();
        viewBlogPost($post);

        expect($post->fresh()->views_count)->toBe(2);
    });

    it('ignores bots', function (string $userAgent) {
        $post = BlogPost::factory()->live()->create();

        viewBlogPost($post, $userAgent)->assertNoContent();

        expect($post->fresh()->views_count)->toBe(0);
    })->with([
        'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        'Mozilla/5.0 (X11; Linux x86_64) HeadlessChrome/140.0',
        'curl/8.1',
        '',
    ]);

    it('ignores the developer but counts other signed-in users', function () {
        $post = BlogPost::factory()->live()->create();

        actingAs(User::factory()->createOne(['is_dev' => true]));
        viewBlogPost($post);
        expect($post->fresh()->views_count)->toBe(0);

        actingAs(User::factory()->createOne());
        viewBlogPost($post);
        expect($post->fresh()->views_count)->toBe(1);
    });

    it('has nothing to count on a draft', function () {
        viewBlogPost(BlogPost::factory()->create())->assertNotFound();
    });

    it('never stores the address', function () {
        viewBlogPost(BlogPost::factory()->live()->create());

        $view = BlogPostView::query()->sole();

        expect(json_encode($view->getAttributes()))->not->toContain('127.0.0.1')
            ->and($view->visitor_hash)->not->toBe(hash('sha256', '127.0.0.1'));
    });

    it('prunes old rows and keeps the total', function () {
        $post = BlogPost::factory()->live()->create();
        viewBlogPost($post);

        travel(config('blog.views.keep_days') + 1)->days();
        viewBlogPost($post);
        artisan('model:prune', ['--model' => [BlogPostView::class]]);

        expect(BlogPostView::query()->count())->toBe(1)
            ->and($post->fresh()->views_count)->toBe(2);
    });
});

function viewBlogPost(BlogPost $post, string $userAgent = READER_BROWSER): TestResponse
{
    return withHeaders(['User-Agent' => $userAgent])->post(route('blog.views', ['slug' => $post->slug]));
}
