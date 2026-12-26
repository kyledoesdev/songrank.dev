<?php

use App\Enums\Blog\BlogPostType;
use App\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPosts\Pages\EditBlogPost;
use App\Models\BlogPost;
use Livewire\Livewire;

describe('writing a post', function () {
    it('creates a draft by the signed-in admin with a slug from the title', function () {
        $kyle = kyle();

        Livewire::actingAs($kyle)
            ->test(CreateBlogPost::class)
            ->fillForm(['title' => 'Hello there world'])
            ->assertSchemaStateSet(['slug' => 'hello-there-world'])
            ->fillForm(['excerpt' => 'Short', 'body' => '## Hi', 'type' => BlogPostType::ARTICLE->value])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(BlogPost::query()->sole())
            ->user_id->toBe($kyle->getKey())
            ->isLive()->toBeFalse()
            ->body_html->toContain('<h2');
    });

    it('turns down a slug that is taken, reserved or malformed', function (string $slug) {
        BlogPost::factory()->create(['slug' => 'taken']);

        Livewire::actingAs(kyle())
            ->test(CreateBlogPost::class)
            ->fillForm(['title' => 'Post', 'slug' => $slug, 'excerpt' => 'Short', 'body' => 'Body'])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    })->with(['taken', 'feed', 'Not A Slug']);

    it('locks the slug once the post is live', function () {
        $draft = BlogPost::factory()->create();
        $live = BlogPost::factory()->live()->create();
        $kyle = kyle();

        Livewire::actingAs($kyle)->test(EditBlogPost::class, ['record' => $draft->getKey()])->assertFormFieldEnabled('slug');
        Livewire::actingAs($kyle)->test(EditBlogPost::class, ['record' => $live->getKey()])->assertFormFieldDisabled('slug');
    });

    it('publishes when it gets a date', function () {
        $post = BlogPost::factory()->create();

        Livewire::actingAs(kyle())
            ->test(EditBlogPost::class, ['record' => $post->getKey()])
            ->fillForm(['published_at' => now()->subMinute()])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($post->fresh()->isLive())->toBeTrue();
    });
});
