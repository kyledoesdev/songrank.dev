<?php

use App\Livewire\Comments\CommentItem;
use App\Models\BlogPost;
use App\Models\Comment;
use App\Models\User;
use App\Notifications\NewComment;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Comments\Exceptions\CannotCreateComment;
use Spatie\Comments\Models\Reaction;
use Spatie\Comments\Support\Config;

use function Pest\Laravel\get;

describe('comments on a post', function () {
    it('shows them to guests unless they are turned off', function () {
        $open = BlogPost::factory()->live()->create();
        $closed = BlogPost::factory()->live()->create(['comments_enabled' => false]);

        get($open->url())->assertOk()->assertSeeLivewire('comments');
        get($closed->url())->assertOk()->assertDontSeeLivewire('comments');
    });

    it('keeps guests from writing one', function () {
        $post = BlogPost::factory()->live()->create();

        expect(fn () => $post->comment('hello'))->toThrow(CannotCreateComment::class);
    });

    it('tells the author about a new one', function () {
        $post = BlogPost::factory()->live()->create();
        $reader = User::factory()->createOne();
        Notification::fake();

        $post->comment('Great month', $reader);

        Notification::assertSentTo($post->user, NewComment::class);
    });
});

describe('reactions', function () {
    it('takes them from signed-in users only', function () {
        $comment = commentOnBlogPost();
        $reaction = Config::allowedReactions()[0];
        $props = ['comment' => $comment, 'showAvatar' => false, 'newestFirst' => true, 'writable' => true, 'showReplies' => true, 'showReactions' => true];

        Livewire::test('comments-comment', $props)
            ->call('toggleReaction', $reaction)
            ->assertForbidden();

        expect(Reaction::query()->count())->toBe(0);

        Livewire::actingAs(User::factory()->createOne())
            ->test('comments-comment', $props)
            ->assertOk()
            ->call('toggleReaction', $reaction);

        expect(Reaction::query()->count())->toBe(1);
    });

    it('swaps the package component for ours', function () {
        expect(Livewire::test('comments-comment', [
            'comment' => commentOnBlogPost(), 'showAvatar' => false, 'newestFirst' => true, 'writable' => true, 'showReplies' => true, 'showReactions' => true,
        ])->instance())->toBeInstanceOf(CommentItem::class);
    });
});

function commentOnBlogPost(): Comment
{
    return BlogPost::factory()->live()->create()->comment('First', User::factory()->createOne());
}
