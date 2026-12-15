<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RankingSortingState extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'ranking_id',
        'sorting_state',
        'aprox_comparisons',
        'completed_comparisons',
    ];

    protected function casts(): array
    {
        return [
            'sorting_state' => 'array',
        ];
    }

    public function ranking(): BelongsTo
    {
        return $this->belongsTo(Ranking::class);
    }

    /**
     * A sort that has made no comparisons yet, over the songs in the order given.
     *
     * @param  list<int>  $songIds
     * @return array{sorting_state: array<string, mixed>, aprox_comparisons: int, completed_comparisons: int}
     */
    public static function startingWith(array $songIds): array
    {
        $songsCount = count($songIds);

        return [
            'sorting_state' => [
                'ids' => $songIds,
                'stack' => [
                    [
                        'type' => 'sort',
                        'start' => 0,
                        'end' => $songsCount - 1,
                        'depth' => 0,
                    ],
                ],
                'current_merge' => null,
                'completed_segments' => [],
                'decision_history' => [],
                'removed_ids' => [],
            ],
            'aprox_comparisons' => self::approximateComparisons($songsCount),
            'completed_comparisons' => 0,
        ];
    }

    public static function approximateComparisons(int $songCount): int
    {
        return $songCount > 1 ? intval($songCount * log($songCount, 2)) : 0;
    }

    /**
     * Removes a song from the sort, including every undo step, and remembers it
     * in removed_ids so the sort skips it if it comes up again.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public static function withoutSong(array $state, int $songId): array
    {
        $state = self::pruneSong(self::normalized($state), $songId);

        $state['decision_history'] = collect($state['decision_history'] ?? [])
            ->map(fn (array $snapshot) => self::pruneSong($snapshot, $songId))
            ->all();

        return $state;
    }

    /**
     * Brings a state saved in the older, larger shape up to date. That shape copied the
     * whole song list into every task and kept a full copy of the state per undo step,
     * which made a long ranking's state hundreds of kilobytes, read and written on every
     * pick. Now the list is stored once, a finished merge drops the two halves it used,
     * and an undo step keeps only what a pick changes.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public static function normalized(array $state): array
    {
        $history = $state['decision_history'] ?? [];

        if (array_key_exists('ids', $state) && ! collect($history)->contains(fn (array $step) => array_key_exists('completed_segments', $step))) {
            return $state;
        }

        $state['ids'] ??= self::originalIds($state);
        $state = self::compacted($state);

        $snapshots = collect($history)
            ->map(fn (array $step) => array_key_exists('completed_segments', $step) ? self::compacted($step) : $step)
            ->values()
            ->all();

        $state['decision_history'] = collect($snapshots)
            ->map(function (array $snapshot, int $index) use ($snapshots, $state) {
                if (! array_key_exists('completed_segments', $snapshot)) {
                    return $snapshot;
                }

                return self::undoStep($snapshot, $snapshots[$index + 1] ?? $state, $snapshot['completed_comparisons'] ?? 0);
            })
            ->all();

        return $state;
    }

    /**
     * What it takes to go from the state after a pick back to the state before it.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{current_merge: array<string, mixed>|null, stack: list<array<string, mixed>>, added_segments: list<string>, replaced_segments: array<string, list<int>>, completed_comparisons: int}
     */
    public static function undoStep(array $before, array $after, int $completedComparisons): array
    {
        $beforeSegments = $before['completed_segments'] ?? [];
        $afterSegments = $after['completed_segments'] ?? [];

        return [
            'current_merge' => $before['current_merge'] ?? null,
            'stack' => $before['stack'] ?? [],
            'added_segments' => array_values(array_map('strval', array_keys(array_diff_key($afterSegments, $beforeSegments)))),
            'replaced_segments' => collect($beforeSegments)
                ->filter(fn (array $ids, string $key) => ($afterSegments[$key] ?? null) !== $ids)
                ->all(),
            'completed_comparisons' => $completedComparisons,
        ];
    }

    /**
     * The state as it was before the pick an undo step was taken for.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $step
     * @return array<string, mixed>
     */
    public static function undone(array $state, array $step): array
    {
        $segments = $state['completed_segments'] ?? [];

        foreach ($step['added_segments'] as $key) {
            unset($segments[$key]);
        }

        foreach ($step['replaced_segments'] as $key => $ids) {
            $segments[$key] = $ids;
        }

        return [
            ...$state,
            'current_merge' => $step['current_merge'],
            'stack' => $step['stack'],
            'completed_segments' => $segments,
        ];
    }

    /**
     * The key of the segment that holds the whole sorted list: positions run over every
     * song the sort started with, removed ones included.
     *
     * @param  array<string, mixed>  $state
     */
    public static function finalSegmentKey(array $state, int $remainingSongCount): string
    {
        return '0-'.($remainingSongCount + count($state['removed_ids'] ?? []) - 1);
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function pruneSong(array $state, int $songId): array
    {
        $without = fn (array $ids): array => collect($ids)
            ->reject(fn (int $id) => $id === $songId)
            ->values()
            ->all();

        $state['removed_ids'] = collect($state['removed_ids'] ?? [])
            ->push($songId)
            ->unique()
            ->values()
            ->all();

        foreach (['completed_segments', 'replaced_segments'] as $segments) {
            if (array_key_exists($segments, $state)) {
                $state[$segments] = collect($state[$segments])->map($without)->all();
            }
        }

        if (filled($state['current_merge'] ?? null)) {
            $state['current_merge'] = [
                ...$state['current_merge'],
                ...collect($state['current_merge'])
                    ->only(['left_ids', 'right_ids', 'result_ids'])
                    ->map($without)
                    ->all(),
            ];
        }

        return $state;
    }

    /**
     * The shuffled list the sort started from, which the older shape kept on each task.
     *
     * @param  array<string, mixed>  $state
     * @return list<int>
     */
    private static function originalIds(array $state): array
    {
        return collect([$state, ...($state['decision_history'] ?? [])])
            ->flatMap(fn (array $snapshot) => [...($snapshot['stack'] ?? []), $snapshot['current_merge'] ?? []])
            ->first(fn (array $task) => array_key_exists('ids', $task))['ids'] ?? [];
    }

    /**
     * Strips the per-task song lists and drops every segment a finished merge has already
     * used up, which is any segment whose parent is finished too.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function compacted(array $state): array
    {
        $withoutIds = fn (?array $task): ?array => is_null($task) ? null : collect($task)->except('ids')->all();

        $state['stack'] = collect($state['stack'] ?? [])->map($withoutIds)->all();
        $state['current_merge'] = $withoutIds($state['current_merge'] ?? null);

        $segments = $state['completed_segments'] ?? [];

        foreach (array_keys($segments) as $key) {
            [$start, $end] = array_map('intval', explode('-', (string) $key));

            if ($start === $end) {
                continue;
            }

            $mid = intval(($start + $end) / 2);
            unset($segments["{$start}-{$mid}"], $segments[($mid + 1)."-{$end}"]);
        }

        $state['completed_segments'] = $segments;

        return $state;
    }
}
