<?php

use App\Livewire\SongRank\ProgressTabs\CurrentOrder;
use App\Livewire\SongRank\ProgressTabs\TracksList;
use App\Livewire\SongRank\SongRankProcess;
use App\Models\Ranking;
use App\Models\RankingSortingState;
use App\Models\Song;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\assertNotSoftDeleted;
use function Pest\Laravel\assertSoftDeleted;

/*
 * Songs go into the sort back to front (number 5 first), so with five songs the
 * comparisons run: 5 v 4, 4 v 3, 2 v 1, 3 v 1, 3 v 2.
 */

describe('removing a song while ranking', function () {
    test('removing one of the current pair takes it out and loads the next pair', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        $removed = songNumbered($ranking, 5);

        expect([$component->get('currentSong1')['id'], $component->get('currentSong2')['id']])
            ->toContain($removed->getKey());

        $component->call('removeInProgressSong', $removed->getKey());

        assertSoftDeleted($removed);
        expect([$component->get('currentSong1')['id'], $component->get('currentSong2')['id']])
            ->not->toContain($removed->getKey())
            ->and($component->get('currentSong1'))->not->toBeEmpty()
            ->and($component->get('currentSong2'))->not->toBeEmpty();
    });

    test('the ranking finishes in order without the removed song', function (int $choicesFirst, int $removedNumber) {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        simulateRankingComparisons($component, maxComparisons: $choicesFirst);

        $removed = songNumbered($ranking, $removedNumber);
        $component->call('removeInProgressSong', $removed->getKey());

        rankAvoiding($component, $removed->getKey());

        expect($ranking->refresh()->is_ranked)->toBeTrue();
        assertSoftDeleted($removed);
        expect(Song::withTrashed()->find($removed->getKey())->rank)->toBe(0);

        $expectedTitles = collect(expectedSongTitles(5))->except($removedNumber)->values()->all();

        expect($ranking->songs()->get()->pluck('title')->all())->toBe($expectedTitles)
            ->and($ranking->songs()->get()->pluck('rank')->all())->toBe([1, 2, 3, 4]);
    })->with([
        'one of the current pair, before any choice' => [0, 5],
        'still waiting in the stack' => [0, 1],
        'in a completed segment and the current merge' => [1, 5],
        'in a completed segment, with merges still to come' => [2, 4],
        'already placed in the merge result' => [4, 1],
    ]);

    test('removing the last song on one side of the final merge finishes the ranking', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        simulateRankingComparisons($component, maxComparisons: 4);

        $removed = songNumbered($ranking, 2);

        expect($component->get('currentSong2')['id'])->toBe($removed->getKey());

        $component->call('removeInProgressSong', $removed->getKey())
            ->assertRedirect(route('ranking', ['id' => $ranking->getKey()]));

        expect($ranking->refresh()->is_ranked)->toBeTrue()
            ->and($ranking->songs()->pluck('rank')->all())->toBe([1, 2, 3, 4]);
    });

    test('progress is recalculated for the smaller ranking', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $sortingState = sortingStateInOrder($ranking);
        $component = rankingProcess($user, $ranking, $sortingState);

        simulateRankingComparisons($component, maxComparisons: 2);

        $component->call('removeInProgressSong', songNumbered($ranking, 1)->getKey());

        $sortingState->refresh();

        expect($sortingState->aprox_comparisons)->toBe(RankingSortingState::approximateComparisons(4))
            ->and($sortingState->completed_comparisons)->toBe(2);
    });

    test('a resumed ranking never shows the removed song', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $sortingState = sortingStateInOrder($ranking);

        $removed = songNumbered($ranking, 1);
        rankingProcess($user, $ranking, $sortingState)->call('removeInProgressSong', $removed->getKey());

        expect($sortingState->refresh()->sorting_state['removed_ids'])->toBe([$removed->getKey()]);

        $resumed = rankingProcess($user, Ranking::find($ranking->getKey()), $sortingState->fresh());

        rankAvoiding($resumed, $removed->getKey());

        expect($ranking->refresh()->is_ranked)->toBeTrue()
            ->and($ranking->songs()->pluck('rank')->all())->toBe([1, 2, 3, 4]);
    });

    test('undo after a removal never brings the song back', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        simulateRankingComparisons($component, maxComparisons: 1);

        $removed = songNumbered($ranking, 5);
        $component->call('removeInProgressSong', $removed->getKey())
            ->assertSet('canUndo', true)
            ->call('undoLastChoice');

        rankAvoiding($component, $removed->getKey());

        expect($ranking->refresh()->is_ranked)->toBeTrue()
            ->and($ranking->songs()->pluck('rank')->all())->toBe([1, 2, 3, 4]);
    });

    test('undo after a removal still restores the earlier pair', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        simulateRankingComparisons($component, maxComparisons: 1);

        $pairBefore = [$component->get('currentSong1')['id'], $component->get('currentSong2')['id']];

        simulateRankingComparisons($component, maxComparisons: 1);

        $component->call('removeInProgressSong', songNumbered($ranking, 5)->getKey())
            ->call('undoLastChoice');

        expect([$component->get('currentSong1')['id'], $component->get('currentSong2')['id']])->toBe($pairBefore);
    });
});

describe('guards', function () {
    test('a ranking cannot go below the minimum number of songs', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(Ranking::MIN_SONGS + 1));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        $first = Song::find($component->get('currentSong1')['id']);
        $component->call('removeInProgressSong', $first->getKey());

        assertSoftDeleted($first);

        $second = Song::find($component->get('currentSong1')['id']);
        $component->call('removeInProgressSong', $second->getKey());

        assertNotSoftDeleted($second);
        expect(alertsFrom($component)->pluck('icon')->all())->toBe(['error'])
            ->and($ranking->songs()->count())->toBe(Ranking::MIN_SONGS);
    });

    test('a song from another ranking is ignored', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $otherRanking = algorithmRanking(User::factory()->createOne(), 'Someone Else', expectedSongTitles(3));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        $otherSong = $otherRanking->songs()->first();
        $component->call('removeInProgressSong', $otherSong->getKey());

        assertNotSoftDeleted($otherSong);

        $ownSong = songNumbered($ranking, 1);
        $component->call('removeInProgressSong', $ownSong->getKey());

        assertSoftDeleted($ownSong);
    });
});

describe('removing from the progress modal', function () {
    test('a song waiting in the stack can be removed from the all tracks tab', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $component = rankingProcess($user, $ranking, sortingStateInOrder($ranking));

        $removed = songNumbered($ranking, 1);

        $component->dispatch('remove-in-progress-song', songId: $removed->getKey())
            ->assertDispatched('in-progress-song-removed');

        assertSoftDeleted($removed);

        rankAvoiding($component, $removed->getKey());

        expect($ranking->refresh()->is_ranked)->toBeTrue()
            ->and($ranking->songs()->pluck('rank')->all())->toBe([1, 2, 3, 4]);
    });

    test('the all tracks tab drops a removed song and offers removal only above the minimum', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(Ranking::MIN_SONGS + 1));
        $removed = songNumbered($ranking, 1);

        $tracks = Livewire::actingAs($user)->test(TracksList::class, ['ranking' => $ranking->load('songs')])
            ->assertViewHas('canRemoveSongs', true)
            ->assertViewHas('songs', fn ($songs) => $songs->contains('id', $removed->getKey()));

        $removed->delete();

        $tracks->dispatch('in-progress-song-removed')
            ->assertViewHas('canRemoveSongs', false)
            ->assertViewHas('songs', fn ($songs) => ! $songs->contains('id', $removed->getKey()));
    });

    test('the current order tab drops a removed song', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Removal Test', expectedSongTitles(5));
        $sortingState = sortingStateInOrder($ranking);
        $removed = songNumbered($ranking, 1);

        $order = Livewire::actingAs($user)->test(CurrentOrder::class, [
            'ranking' => $ranking,
            'songs' => $ranking->songs()->with('artist')->get(),
            'sortingState' => $sortingState,
        ]);

        expect($order->get('songs')->contains('id', $removed->getKey()))->toBeTrue();

        $removed->delete();
        $order->dispatch('in-progress-song-removed');

        expect($order->get('songs')->contains('id', $removed->getKey()))->toBeFalse();
    });
});

describe('pruning the sorting state', function () {
    test('a song is taken out of everything already sorted and every undo snapshot', function () {
        $stack = [['type' => 'sort', 'start' => 0, 'end' => 2, 'depth' => 0]];

        $state = [
            'ids' => [1, 2, 3],
            'stack' => $stack,
            'current_merge' => ['type' => 'merge', 'left_key' => '0-0', 'right_key' => '1-1', 'start' => 0, 'mid' => 0, 'end' => 1],
            'completed_segments' => ['0-0' => [1], '1-1' => [2]],
            'decision_history' => [[
                'current_merge' => ['left_ids' => [2], 'right_ids' => [3], 'result_ids' => [1]],
                'stack' => $stack,
                'added_segments' => ['1-1'],
                'replaced_segments' => ['0-0' => [2]],
                'completed_comparisons' => 3,
            ]],
        ];

        $pruned = RankingSortingState::withoutSong($state, 2);

        expect($pruned['stack'])->toBe($stack)
            ->and($pruned['ids'])->toBe([1, 2, 3])
            ->and($pruned['current_merge'])->toBe($state['current_merge'])
            ->and($pruned['completed_segments'])->toBe(['0-0' => [1], '1-1' => []])
            ->and($pruned['removed_ids'])->toBe([2])
            ->and($pruned['decision_history'][0]['current_merge'])->toBe(['left_ids' => [], 'right_ids' => [3], 'result_ids' => [1]])
            ->and($pruned['decision_history'][0]['replaced_segments'])->toBe(['0-0' => []])
            ->and($pruned['decision_history'][0]['added_segments'])->toBe(['1-1'])
            ->and($pruned['decision_history'][0]['completed_comparisons'])->toBe(3);
    });

    test('the final segment key counts removed songs', function (array $state, int $remainingSongCount) {
        expect(RankingSortingState::finalSegmentKey($state, $remainingSongCount))->toBe('0-4');
    })->with([
        'no removals recorded' => [[], 5],
        'two removed' => [['removed_ids' => [7, 8]], 3],
    ]);
});

function rankingProcess(User $user, Ranking $ranking, RankingSortingState $sortingState): Testable
{
    return Livewire::actingAs($user)->test(SongRankProcess::class, [
        'ranking' => $ranking,
        'sortingState' => $sortingState,
    ]);
}

function songNumbered(Ranking $ranking, int $number): Song
{
    return $ranking->songs()->where('title', expectedSongTitles($number)[$number])->firstOrFail();
}

/**
 * Answers every remaining comparison correctly, failing if the removed song is ever shown.
 */
function rankAvoiding(Testable $component, int $removedSongId): void
{
    for ($i = 0; $i < 50 && filled($component->get('currentSong1')); $i++) {
        expect([$component->get('currentSong1')['id'], $component->get('currentSong2')['id']])
            ->not->toContain($removedSongId);

        simulateRankingComparisons($component, maxComparisons: 1);
    }
}
