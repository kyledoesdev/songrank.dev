<?php

use App\Enums\Blog\BlogPostType;
use App\Livewire\Blog\BlogIndex;
use App\Livewire\Blog\BlogPostShow;
use App\Models\BlogPost;
use App\Models\BlogSettings;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

describe('the blog page', function () {
    it('lists live posts newest first and leaves out drafts and scheduled ones', function () {
        $older = BlogPost::factory()->live()->create(['published_at' => now()->subMonth()]);
        $newer = BlogPost::factory()->live()->create();
        BlogPost::factory()->create();
        BlogPost::factory()->scheduled()->create();

        $posts = Livewire::test(BlogIndex::class)->instance()->posts;

        expect($posts->modelKeys())->toBe([$newer->getKey(), $older->getKey()]);
    });

    it('filters by type', function () {
        $release = BlogPost::factory()->live()->release()->create();
        BlogPost::factory()->live()->create();

        $posts = Livewire::withQueryParams(['type' => BlogPostType::RELEASE->value])
            ->test(BlogIndex::class)
            ->instance()->posts;

        expect($posts->modelKeys())->toBe([$release->getKey()]);
    });

    it('shows as many posts as the blog settings say', function () {
        BlogPost::factory()->live()->count(3)->create();
        BlogSettings::query()->create(['posts_per_page' => 2, 'feed_posts' => 1]);

        expect(Livewire::test(BlogIndex::class)->instance()->posts)->toHaveCount(2)
            ->and(BlogPost::query()->forFeed()->get())->toHaveCount(1);
    });

    it('opens for guests with and without posts', function () {
        get(route('blog'))->assertOk();

        $post = BlogPost::factory()->live()->create();

        get(route('blog'))->assertOk()->assertSee('href="'.$post->url().'"', escape: false);
    });
});

describe('a post', function () {
    it('opens for guests once live, with its schema, feed and Markdown copy', function () {
        $post = BlogPost::factory()->live()->create();

        $response = get($post->url())
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$post->url().'"', escape: false)
            ->assertSee(route('blog.feed'), escape: false)
            ->assertSee(route('blog.markdown', ['slug' => $post->slug]), escape: false);

        $schema = collect(seoSchemas($response))->firstWhere('@type', 'BlogPosting');

        expect($schema['headline'])->toBe($post->title)
            ->and($schema['author']['name'])->toBe($post->user->name)
            ->and(seoDescriptions($response))->toBe([$post->excerpt]);
    });

    it('links its sections in a sidebar once there are enough to need one', function () {
        $long = BlogPost::factory()->live()->create(['body' => "## One\n\nText\n\n## Two\n\nText\n\n## Three\n\nText"]);
        $short = BlogPost::factory()->live()->create(['body' => "## One\n\nText"]);

        get($long->url())
            ->assertSee('data-section="one"', escape: false)
            ->assertSee('data-section="three"', escape: false);

        get($short->url())->assertDontSee('data-section="one"', escape: false);
    });

    it('hides a draft from everyone but the developer', function (string $state) {
        $post = BlogPost::factory()->when($state === 'scheduled', fn ($factory) => $factory->scheduled())->create();

        get($post->url())->assertNotFound();
        actingAs(User::factory()->createOne())->get($post->url())->assertNotFound();

        actingAs(User::factory()->createOne(['is_dev' => true]))
            ->get($post->url())
            ->assertOk()
            ->assertSee('<meta name="robots" content="none"', escape: false)
            ->assertDontSee('postView(', escape: false);
    })->with(['draft', 'scheduled']);

    it('suggests the posts on either side, or two from one side at the ends', function () {
        [$first, $second, $third, $fourth] = collect([4, 3, 2, 1])
            ->map(fn (int $days) => BlogPost::factory()->live()->create(['published_at' => now()->subDays($days)]));
        BlogPost::factory()->scheduled()->create();

        $suggestedOn = fn (BlogPost $post) => Livewire::test(BlogPostShow::class, ['slug' => $post->slug])->viewData('nearby')->modelKeys();

        expect($suggestedOn($second))->toBe([$third->getKey(), $first->getKey()])
            ->and($suggestedOn($fourth))->toBe([$third->getKey(), $second->getKey()])
            ->and($suggestedOn($first))->toBe([$third->getKey(), $second->getKey()]);
    });

    it('suggests nothing when it is the only post', function () {
        $post = BlogPost::factory()->live()->create();

        expect(Livewire::test(BlogPostShow::class, ['slug' => $post->slug])->viewData('nearby'))->toBeEmpty();
    });

    it('sends a guest back to the post after signing in', function () {
        $post = BlogPost::factory()->live()->create();

        get(route('spotify.login', ['post' => $post->slug]))->assertRedirect();

        expect(session('url.intended'))->toBe($post->url().'#comments');
    });
});

describe('the body', function () {
    it('drops raw HTML and unsafe links but keeps Markdown', function () {
        $post = BlogPost::factory()->create([
            'body' => "## A heading\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1)) **bold**",
        ]);

        expect($post->body_html)
            ->toContain('<h2 id="a-heading">')
            ->toContain('<strong>bold</strong>')
            ->not->toContain('<script')
            ->not->toContain('javascript:');
    });

    it('renders again when it is edited', function () {
        $post = BlogPost::factory()->create();

        $post->update(['body' => '## Brand new']);

        expect($post->fresh()->body_html)->toContain('id="brand-new"')
            ->and($post->sections()->all())->toBe([['id' => 'brand-new', 'title' => 'Brand new']]);
    });
});

describe('the feed and the Markdown copy', function () {
    it('feeds live posts as valid XML', function () {
        $post = BlogPost::factory()->live()->create(['title' => 'Rock & roll <3']);
        $draft = BlogPost::factory()->create();

        $xml = get(route('blog.feed'))->assertOk()->getContent();
        $feed = simplexml_load_string($xml);

        expect((string) $feed->entry[0]->title)->toBe($post->title)
            ->and($feed->entry)->toHaveCount(1)
            ->and($xml)->not->toContain($draft->url());
    });

    it('serves live posts as Markdown and nothing else', function () {
        $post = BlogPost::factory()->live()->create();
        $draft = BlogPost::factory()->create();

        $response = get(route('blog.markdown', ['slug' => $post->slug]))->assertOk();

        expect($response->headers->get('Content-Type'))->toStartWith('text/markdown')
            ->and($response->getContent())->toContain($post->body);

        get(route('blog.markdown', ['slug' => $draft->slug]))->assertNotFound();
    });

    it('puts live posts in the sitemap', function () {
        $post = BlogPost::factory()->live()->create();
        $draft = BlogPost::factory()->create();

        $xml = get(route('sitemap'))->assertOk()->getContent();

        expect($xml)->toContain($post->url())->not->toContain($draft->url());
    });
});
