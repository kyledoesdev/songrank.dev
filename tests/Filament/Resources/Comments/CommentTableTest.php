<?php

use App\Filament\Resources\Comments\Pages\ListComments;
use App\Filament\Resources\Comments\Tables\CommentsTable;
use App\Models\Comment;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(fn () => actingAs(kyle()));

describe('finding a comment', function () {
    it('searches what was written', function () {
        $ranking = publicCompletedRanking();
        $wanted = $ranking->comment('the bridge on track four', User::factory()->createOne());
        $other = $ranking->comment('great list', User::factory()->createOne());

        Livewire::test(ListComments::class)
            ->searchTable('bridge on track')
            ->assertCanSeeTableRecords([Comment::find($wanted->getKey())])
            ->assertCanNotSeeTableRecords([Comment::find($other->getKey())]);
    });

    it('searches who wrote it', function () {
        $ranking = publicCompletedRanking();
        $wanted = $ranking->comment('great list', User::factory()->createOne(['name' => 'Findable Commenter']));
        $other = $ranking->comment('great list', User::factory()->createOne());

        Livewire::test(ListComments::class)
            ->searchTable('Findable Commenter')
            ->assertCanSeeTableRecords([Comment::find($wanted->getKey())])
            ->assertCanNotSeeTableRecords([Comment::find($other->getKey())]);
    });

    it('filters by the kind of record commented on', function () {
        $onReview = publicPublishedReview()->comment('nice review', User::factory()->createOne());
        $onRanking = publicCompletedRanking()->comment('nice list', User::factory()->createOne());

        Livewire::test(ListComments::class)
            ->filterTable('commentable_type', Review::class)
            ->assertCanSeeTableRecords([Comment::find($onReview->getKey())])
            ->assertCanNotSeeTableRecords([Comment::find($onRanking->getKey())]);
    });
});

describe('reading a comment in the table', function () {
    it('cuts a long one short and keeps the whole of it in the tooltip', function () {
        $written = str_repeat('a very long opinion ', 20);
        $comment = Comment::find(publicCompletedRanking()->comment($written, User::factory()->createOne())->getKey());

        $table = Livewire::test(ListComments::class)->instance()->getTable();
        $column = $table->getColumn('text')->record($comment);

        expect(mb_strlen($column->formatState($column->getState())))->toBeLessThanOrEqual(CommentsTable::SHOWN_CHARACTERS + 3)
            ->and($column->getTooltip())->toBe(trim($written));
    });

    it('leaves a short one whole, as plain text', function () {
        $comment = Comment::find(publicCompletedRanking()->comment("I'm **sold**", User::factory()->createOne())->getKey());
        $comment->forceFill(['text' => '<p>I&#039;m <strong>sold</strong></p><p>Really</p>'])->saveQuietly();

        $column = Livewire::test(ListComments::class)
            ->assertTableColumnStateSet('text', "I'm sold Really", $comment)
            ->instance()->getTable()->getColumn('text')->record($comment);

        expect($column->getTooltip())->toBeNull();
    });
});

describe('viewing a comment on the site', function () {
    it('links a comment to its place on the record', function () {
        $tierlist = publicCompletedTierlist();
        $comment = Comment::find($tierlist->comment('great tiers', User::factory()->createOne())->getKey());

        Livewire::test(ListComments::class)
            ->assertActionHasUrl(TestAction::make('viewOnSite')->table($comment), $tierlist->url()."#comment-{$comment->getKey()}");
    });

    it('links a reply to the record its thread is on', function () {
        $ranking = publicCompletedRanking();
        $parent = $ranking->comment('great list', $ranking->user);
        $reply = Comment::find($parent->comment('thanks!', User::factory()->createOne())->getKey());

        Livewire::test(ListComments::class)
            ->assertActionHasUrl(TestAction::make('viewOnSite')->table($reply), $ranking->url()."#comment-{$reply->getKey()}");
    });
});

describe('sorting comments', function () {
    it('lists the newest comments first', function () {
        $ranking = publicCompletedRanking();
        $older = commentWrittenAt($ranking, now()->subWeek());
        $newer = commentWrittenAt($ranking, now());
        $oldest = commentWrittenAt($ranking, now()->subMonth());

        Livewire::test(ListComments::class)
            ->assertCanSeeTableRecords([$newer, $older, $oldest], inOrder: true);
    });

    it('sorts by who wrote it', function () {
        $ranking = publicCompletedRanking();
        $byZed = Comment::find($ranking->comment('great list', User::factory()->createOne(['name' => 'Zed']))->getKey());
        $byAmy = Comment::find($ranking->comment('great list', User::factory()->createOne(['name' => 'Amy']))->getKey());

        Livewire::test(ListComments::class)
            ->sortTable('commentator.name')
            ->assertCanSeeTableRecords([$byAmy, $byZed], inOrder: true)
            ->sortTable('commentator.name', 'desc')
            ->assertCanSeeTableRecords([$byZed, $byAmy], inOrder: true);
    });

    it('finds a comment by its ID', function () {
        $ranking = publicCompletedRanking();
        $wanted = Comment::find($ranking->comment('great list', User::factory()->createOne())->getKey());
        $other = Comment::find($ranking->comment('great list', User::factory()->createOne())->getKey());

        Livewire::test(ListComments::class)
            ->assertTableColumnStateSet('id', $wanted->getKey(), $wanted)
            ->searchTable((string) $wanted->getKey())
            ->assertCanSeeTableRecords([$wanted])
            ->assertCanNotSeeTableRecords([$other]);
    });
});

describe('moderating a comment', function () {
    it('deletes a comment from the table after confirming', function () {
        $ranking = publicCompletedRanking();
        $comment = Comment::find($ranking->comment('spam', User::factory()->createOne())->getKey());
        $kept = Comment::find($ranking->comment('great list', User::factory()->createOne())->getKey());

        Livewire::test(ListComments::class)
            ->assertActionVisible(TestAction::make('view')->table($comment))
            ->assertActionVisible(TestAction::make('edit')->table($comment))
            ->mountAction(TestAction::make('delete')->table($comment))
            ->assertActionMounted(TestAction::make('delete')->table($comment))
            ->callMountedAction()
            ->assertHasNoActionErrors();

        expect(Comment::find($comment->getKey()))->toBeNull()
            ->and(Comment::find($kept->getKey()))->not->toBeNull();
    });
});

function commentWrittenAt(Ranking $ranking, CarbonInterface $at): Comment
{
    $comment = Comment::find($ranking->comment('great list', User::factory()->createOne())->getKey());
    $comment->forceFill(['created_at' => $at])->saveQuietly();

    return $comment;
}
