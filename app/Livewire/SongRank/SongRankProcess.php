<?php

namespace App\Livewire\SongRank;

use App\Actions\CompleteSongRankProcess;
use App\Actions\Rankings\RemoveSongFromInProgressRanking;
use App\Livewire\Concerns\InteractsWithAlerts;
use App\Models\Ranking;
use App\Models\RankingSortingState;
use Exception;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;

class SongRankProcess extends Component
{
    use InteractsWithAlerts;

    public const MAX_UNDO_HISTORY = 10;

    public Ranking $ranking;

    public RankingSortingState $sortingState;

    public array $currentSong1 = [];

    public array $currentSong2 = [];

    public bool $showEmbeds = true;

    public bool $canUndo = false;

    public int $progressPercentage = 0;

    protected $listeners = ['toggleEmbeds'];

    public function mount(): void
    {
        $this->ranking->loadMissing('songs', 'songs.artist');
        $this->showEmbeds = ! $this->ranking->isShowType();

        if (! $this->ranking->is_ranked) {
            $this->initializeSorting();
        }
    }

    protected function initializeSorting(): void
    {
        if (! $this->sortingState->sorting_state) {
            $this->startNewSorting();
        }

        $state = $this->sortingState->sorting_state;

        $this->canUndo = filled($state['decision_history'] ?? []);
        $this->updateProgressBar();
        $this->save($this->advance($state));
    }

    protected function startNewSorting(): void
    {
        $songIds = $this->ranking->songs()
            ->inRandomOrder()
            ->pluck('id')
            ->toArray();

        $this->sortingState->update(RankingSortingState::startingWith($songIds));
    }

    /**
     * Runs the sort forward in memory until it needs the user to pick between two songs
     * or the list is fully sorted. Nothing is saved here: the caller saves once.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    protected function advance(array $state): array
    {
        while (true) {
            $merge = $state['current_merge'] ?? null;

            if ($merge) {
                $merge += [
                    'left_ids' => array_values($state['completed_segments'][$merge['left_key']] ?? []),
                    'right_ids' => array_values($state['completed_segments'][$merge['right_key']] ?? []),
                    'result_ids' => [],
                ];

                if (filled($merge['left_ids']) && filled($merge['right_ids'])) {
                    $state['current_merge'] = $merge;
                    $this->showPair($merge['left_ids'][0], $merge['right_ids'][0]);

                    return $state;
                }

                $state['completed_segments']["{$merge['start']}-{$merge['end']}"] = [...$merge['result_ids'], ...$merge['left_ids'], ...$merge['right_ids']];
                unset($state['completed_segments'][$merge['left_key']], $state['completed_segments'][$merge['right_key']]);
                $state['current_merge'] = null;

                continue;
            }

            $task = array_pop($state['stack']);

            if (is_null($task)) {
                break;
            }

            if ($task['type'] === 'sort') {
                $this->splitSortTask($task, $state);
            }

            if ($task['type'] === 'merge') {
                $state['current_merge'] = $task;
            }
        }

        return $state;
    }

    /**
     * Saves the state in one write, then finishes the ranking if the whole list is sorted.
     *
     * @param  array<string, mixed>  $state
     */
    protected function save(array $state, ?int $completedComparisons = null): void
    {
        $this->sortingState->update([
            'sorting_state' => $state,
            'completed_comparisons' => $completedComparisons ?? $this->sortingState->completed_comparisons,
        ]);

        $finalKey = RankingSortingState::finalSegmentKey($state, $this->ranking->songs->count());

        if (isset($state['completed_segments'][$finalKey])) {
            $this->complete($state['completed_segments'][$finalKey]);
        }
    }

    /**
     * @param  array{start: int, end: int, depth: int}  $task
     * @param  array<string, mixed>  $state
     */
    protected function splitSortTask(array $task, array &$state): void
    {
        ['start' => $start, 'end' => $end, 'depth' => $depth] = $task;

        if ($start >= $end) {
            $state['completed_segments']["{$start}-{$end}"] = array_values(array_diff(
                array_slice($state['ids'], $start, max(1, $end - $start + 1)),
                $state['removed_ids'] ?? [],
            ));

            return;
        }

        $mid = intval(($start + $end) / 2);

        /* Push tasks in reverse order (LIFO) */
        array_push($state['stack'],
            [
                'type' => 'merge',
                'start' => $start,
                'mid' => $mid,
                'end' => $end,
                'left_key' => "{$start}-{$mid}",
                'right_key' => ($mid + 1)."-{$end}",
                'depth' => $depth + 1,
            ],
            ['type' => 'sort', 'start' => $mid + 1, 'end' => $end, 'depth' => $depth + 1],
            ['type' => 'sort', 'start' => $start, 'end' => $mid, 'depth' => $depth + 1],
        );
    }

    protected function showPair(int $leftId, int $rightId): void
    {
        $songs = $this->ranking->songs->whereIn('id', [$leftId, $rightId])->keyBy('id');

        $this->currentSong1 = [
            ...$songs[$leftId]->only(['id', 'title', 'cover', 'spotify_song_id']),
            'is_podcast' => $songs[$leftId]->artist->is_podcast,
        ];

        $this->currentSong2 = [
            ...$songs[$rightId]->only(['id', 'title', 'cover', 'spotify_song_id']),
            'is_podcast' => $songs[$rightId]->artist->is_podcast,
        ];
    }

    public function chooseSong(int $songId): void
    {
        if (blank($this->sortingState->sorting_state)) {
            return;
        }

        try {
            $before = $this->sortingState->sorting_state;
            $merge = $before['current_merge'] ?? null;

            if (blank($merge['left_ids'] ?? null) || blank($merge['right_ids'] ?? null)) {
                return;
            }

            $side = match ($songId) {
                $merge['left_ids'][0] => 'left_ids',
                $merge['right_ids'][0] => 'right_ids',
                default => null,
            };

            if (is_null($side)) {
                return;
            }

            $merge['result_ids'][] = array_shift($merge[$side]);

            $completedComparisons = $this->sortingState->completed_comparisons;
            $state = $this->advance([...$before, 'current_merge' => $merge]);

            $state['decision_history'] = array_slice([
                ...($before['decision_history'] ?? []),
                $this->undoStep($before, $state, $completedComparisons),
            ], -self::MAX_UNDO_HISTORY);

            $this->canUndo = true;
            $this->save($state, $completedComparisons + 1);
            $this->updateProgressBar();
        } catch (Exception $e) {
            Log::channel('discord_other_updates')->error('Error in chooseSong', ['error' => $e->getMessage()]);
        }
    }

    public function undoLastChoice(): void
    {
        if (blank($this->sortingState->sorting_state)) {
            return;
        }

        $state = $this->sortingState->sorting_state;
        $decisionHistory = $state['decision_history'] ?? [];

        if (empty($decisionHistory)) {
            return;
        }

        try {
            $step = array_pop($decisionHistory);

            $state = [...$this->undone($state, $step), 'decision_history' => $decisionHistory];

            $this->canUndo = filled($decisionHistory);
            $this->save($this->advance($state), $step['completed_comparisons']);
            $this->updateProgressBar();
        } catch (Exception $e) {
            Log::channel('discord_other_updates')->error('Error in undoLastChoice', ['error' => $e->getMessage()]);
        }
    }

    /**
     * What it takes to go from the state after a pick back to the state before it: the
     * merge and stack as they were, and only the segments the pick added or replaced.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{current_merge: array<string, mixed>|null, stack: list<array<string, mixed>>, added_segments: list<string>, replaced_segments: array<string, list<int>>, completed_comparisons: int}
     */
    protected function undoStep(array $before, array $after, int $completedComparisons): array
    {
        $beforeSegments = $before['completed_segments'];
        $afterSegments = $after['completed_segments'];

        return [
            'current_merge' => $before['current_merge'],
            'stack' => $before['stack'],
            'added_segments' => array_map('strval', array_keys(array_diff_key($afterSegments, $beforeSegments))),
            'replaced_segments' => array_filter(
                $beforeSegments,
                fn (array $ids, string $key) => ($afterSegments[$key] ?? null) !== $ids,
                ARRAY_FILTER_USE_BOTH,
            ),
            'completed_comparisons' => $completedComparisons,
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $step
     * @return array<string, mixed>
     */
    protected function undone(array $state, array $step): array
    {
        $segments = array_diff_key($state['completed_segments'], array_flip($step['added_segments']));

        return [
            ...$state,
            'current_merge' => $step['current_merge'],
            'stack' => $step['stack'],
            'completed_segments' => array_replace($segments, $step['replaced_segments']),
        ];
    }

    #[On('remove-in-progress-song')]
    public function removeInProgressSong(int $songId): void
    {
        $song = $this->ranking->songs()->find($songId);

        if (is_null($song)) {
            return;
        }

        if ($this->ranking->songs()->count() <= Ranking::MIN_SONGS) {
            $this->flash(
                title: 'Song not removed',
                message: 'A ranking needs at least '.Ranking::MIN_SONGS.' songs.',
                icon: 'error',
            );

            return;
        }

        try {
            (new RemoveSongFromInProgressRanking)->handle($this->ranking, $song);

            $this->ranking->load('songs', 'songs.artist');
            $this->sortingState->refresh();

            $this->currentSong1 = [];
            $this->currentSong2 = [];
            $this->canUndo = filled($this->sortingState->sorting_state['decision_history'] ?? []);

            $this->dispatch('in-progress-song-removed');

            $this->save($this->advance($this->sortingState->sorting_state));
            $this->updateProgressBar();
        } catch (Exception $e) {
            Log::channel('discord_other_updates')->error('Error in removeInProgressSong', ['error' => $e->getMessage()]);
        }
    }

    protected function updateProgressBar(): void
    {
        $total = $this->sortingState->aprox_comparisons;
        $completed = $this->sortingState->completed_comparisons;

        $this->progressPercentage = $total > 0
            ? min(100, intval(($completed / $total) * 100))
            : 0;
    }

    protected function complete(array $finalSongIds): void
    {
        $this->js('window.showLoader()');

        (new CompleteSongRankProcess)->handle($this->ranking, [
            'finalSongIds' => $finalSongIds,
        ]);

        session()->flash('confetti', true);

        $this->redirect(route('ranking', ['id' => $this->ranking->getKey()]), navigate: true);
    }

    public function toggleEmbeds(): void
    {
        $this->showEmbeds = ! $this->showEmbeds;
    }

    public function render()
    {
        return view('livewire.song-rank.song-rank-process');
    }
}
