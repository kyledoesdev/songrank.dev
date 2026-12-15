<?php

use App\Livewire\SongRank\SongRankProcess;
use App\Livewire\SongRank\SongRankProgressModal;
use App\Models\Ranking;
use App\Models\RankingSortingState;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Livewire;

use function Livewire\on;

describe('saving the sorting state', function () {
    test('each pick saves the state once', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'One Save Per Pick', expectedSongTitles(8));
        $sortingState = sortingStateInOrder($ranking);

        $component = Livewire::actingAs($user)->test(SongRankProcess::class, [
            'ranking' => $ranking,
            'sortingState' => $sortingState,
        ]);

        $saves = 0;
        DB::listen(function (QueryExecuted $query) use (&$saves) {
            if (str_starts_with(strtolower($query->sql), 'update') && str_contains($query->sql, 'ranking_sorting_states')) {
                $saves++;
            }
        });

        foreach (range(1, 8) as $pick) {
            $saves = 0;

            simulateRankingComparisons($component, maxComparisons: 1);

            expect($saves)->toBe(1);
        }

        expect($sortingState->fresh()->completed_comparisons)->toBe(8);
    });

    test('the song list is stored once and merged halves are dropped', function () {
        $user = User::factory()->createOne();
        $songCount = 20;
        $ranking = algorithmRanking($user, 'Compact State', expectedSongTitles($songCount));
        $sortingState = sortingStateInOrder($ranking);

        $component = Livewire::actingAs($user)->test(SongRankProcess::class, [
            'ranking' => $ranking,
            'sortingState' => $sortingState,
        ]);

        foreach (range(1, 30) as $pick) {
            simulateRankingComparisons($component, maxComparisons: 1);

            $state = $sortingState->fresh()->sorting_state;
            $tasks = [...$state['stack'], $state['current_merge'] ?? []];

            expect($state['ids'])->toHaveCount($songCount)
                ->and(collect($tasks)->contains(fn (array $task) => array_key_exists('ids', $task)))->toBeFalse()
                ->and(collect($state['completed_segments'])->sum(fn (array $ids) => count($ids)))->toBeLessThanOrEqual($songCount)
                ->and(collect($state['decision_history'])->contains(fn (array $step) => array_key_exists('completed_segments', $step)))->toBeFalse();
        }
    });

    test('undoing a pick that finished a merge brings back both halves', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Undo Across A Merge', expectedSongTitles(5));
        $sortingState = sortingStateInOrder($ranking);

        $component = Livewire::actingAs($user)->test(SongRankProcess::class, [
            'ranking' => $ranking,
            'sortingState' => $sortingState,
        ]);

        $segmentsBefore = $sortingState->fresh()->sorting_state['completed_segments'];

        simulateRankingComparisons($component, maxComparisons: 1);

        expect($sortingState->fresh()->sorting_state['completed_segments'])->not->toBe($segmentsBefore);

        $component->call('undoLastChoice');

        expect($sortingState->fresh()->sorting_state['completed_segments'])->toEqualCanonicalizing($segmentsBefore);
    });
});

describe('picking a song', function () {
    test('the progress modal is not rebuilt when the pair changes', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Keep The Modal', expectedSongTitles(8));

        $component = Livewire::actingAs($user)->test(SongRankProcess::class, [
            'ranking' => $ranking,
            'sortingState' => sortingStateInOrder($ranking),
        ]);

        $mounted = [];
        on('mount', function (Component $mountedComponent) use (&$mounted) {
            $mounted[] = $mountedComponent::class;
        });

        $pairs = [];

        foreach (range(1, 8) as $pick) {
            $pairs[] = [$component->get('currentSong1')['id'], $component->get('currentSong2')['id']];

            simulateRankingComparisons($component, maxComparisons: 1);
        }

        expect(collect($pairs)->pluck(1)->unique()->count())->toBeGreaterThan(1)
            ->and($mounted)->not->toContain(SongRankProgressModal::class);
    });
});

describe('slimming states saved in the older shape', function () {
    test('a sort with no comparisons yet runs to the right order', function () {
        $user = User::factory()->createOne();
        $expectedSongTitles = expectedSongTitles(5);
        $ranking = algorithmRanking($user, 'Legacy Fresh', $expectedSongTitles);
        $songIds = $ranking->songs()->orderByDesc('id')->pluck('id')->all();

        $sortingState = RankingSortingState::create([
            'ranking_id' => $ranking->getKey(),
            'sorting_state' => [
                'stack' => [['type' => 'sort', 'ids' => $songIds, 'start' => 0, 'end' => 4, 'depth' => 0]],
                'current_merge' => null,
                'completed_segments' => [],
                'decision_history' => [],
                'removed_ids' => [],
            ],
            'aprox_comparisons' => RankingSortingState::approximateComparisons(5),
            'completed_comparisons' => 0,
        ]);

        runSortingStateSlimming();

        expect($sortingState->fresh()->sorting_state)
            ->ids->toBe($songIds)
            ->stack->toBe([['type' => 'sort', 'start' => 0, 'end' => 4, 'depth' => 0]]);

        $component = Livewire::actingAs($user)->test(SongRankProcess::class, [
            'ranking' => $ranking,
            'sortingState' => $sortingState->fresh(),
        ]);

        simulateRankingComparisons($component, maxComparisons: 50);

        expect($ranking->fresh()->is_ranked)->toBeTrue();

        foreach ($ranking->songs()->get() as $song) {
            expect($song->title)->toBe($expectedSongTitles[$song->rank]);
        }
    });

    test('a sort part way through resumes on the same pair and finishes', function () {
        $user = User::factory()->createOne();
        $expectedSongTitles = expectedSongTitles(3);
        $ranking = algorithmRanking($user, 'Legacy Mid Sort', $expectedSongTitles);
        [$first, $second, $third] = legacySortSongIds($ranking);
        $sortingState = legacySortAfterOnePick($ranking, $first, $second, $third);

        runSortingStateSlimming();

        expect($sortingState->fresh()->sorting_state)
            ->ids->toBe([$first, $second, $third])
            ->completed_segments->toBe(['0-1' => [$first, $second], '2-2' => [$third]])
            ->decision_history->toBe([])
            ->current_merge->not->toHaveKey('ids');

        $component = Livewire::actingAs($user)->test(SongRankProcess::class, [
            'ranking' => $ranking,
            'sortingState' => $sortingState->fresh(),
        ]);

        expect([$component->get('currentSong1')['id'], $component->get('currentSong2')['id']])->toBe([$first, $third]);

        $component->assertSet('canUndo', false);

        simulateRankingComparisons($component, maxComparisons: 50);

        expect($ranking->fresh()->is_ranked)->toBeTrue();

        foreach ($ranking->songs()->get() as $song) {
            expect($song->title)->toBe($expectedSongTitles[$song->rank]);
        }
    });

    test('a state already in the slim shape is left alone', function () {
        $user = User::factory()->createOne();
        $ranking = algorithmRanking($user, 'Already Slim', expectedSongTitles(5));
        $sortingState = sortingStateInOrder($ranking);

        $component = Livewire::actingAs($user)->test(SongRankProcess::class, [
            'ranking' => $ranking,
            'sortingState' => $sortingState,
        ]);

        simulateRankingComparisons($component, maxComparisons: 2);

        $before = $sortingState->fresh()->sorting_state;

        runSortingStateSlimming();

        expect($sortingState->fresh()->sorting_state)->toBe($before)
            ->and($before['decision_history'])->toHaveCount(2);
    });
});

function runSortingStateSlimming(): void
{
    (require database_path('migrations/2026_12_15_050644_slim_ranking_sorting_states.php'))->up();
}

/**
 * The ranking's three songs, best first.
 *
 * @return list<int>
 */
function legacySortSongIds(Ranking $ranking): array
{
    return collect(expectedSongTitles(3))
        ->map(fn (string $title) => $ranking->songs()->where('title', $title)->value('id'))
        ->values()
        ->all();
}

/**
 * A three-song sort in the shape saved before the state was slimmed down, one pick in:
 * the best song beat the second, and the third is up against it next.
 */
function legacySortAfterOnePick(Ranking $ranking, int $first, int $second, int $third): RankingSortingState
{
    $ids = [$first, $second, $third];
    $topMerge = ['type' => 'merge', 'ids' => $ids, 'start' => 0, 'mid' => 1, 'end' => 2, 'left_key' => '0-1', 'right_key' => '2-2', 'depth' => 1];
    $firstMerge = ['type' => 'merge', 'ids' => $ids, 'start' => 0, 'mid' => 0, 'end' => 1, 'left_key' => '0-0', 'right_key' => '1-1', 'depth' => 2];

    return RankingSortingState::create([
        'ranking_id' => $ranking->getKey(),
        'sorting_state' => [
            'stack' => [],
            'current_merge' => [...$topMerge, 'left_ids' => [$first, $second], 'right_ids' => [$third], 'result_ids' => []],
            'completed_segments' => ['0-0' => [$first], '1-1' => [$second], '0-1' => [$first, $second], '2-2' => [$third]],
            'decision_history' => [[
                'stack' => [$topMerge, ['type' => 'sort', 'ids' => $ids, 'start' => 2, 'end' => 2, 'depth' => 1]],
                'current_merge' => [...$firstMerge, 'left_ids' => [$first], 'right_ids' => [$second], 'result_ids' => []],
                'completed_segments' => ['0-0' => [$first], '1-1' => [$second]],
                'removed_ids' => [],
                'completed_comparisons' => 0,
            ]],
            'removed_ids' => [],
        ],
        'aprox_comparisons' => RankingSortingState::approximateComparisons(3),
        'completed_comparisons' => 1,
    ]);
}
