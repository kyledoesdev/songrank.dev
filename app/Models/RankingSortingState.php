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
        $state = self::pruneSong($state, $songId);

        $state['decision_history'] = collect($state['decision_history'] ?? [])
            ->map(fn (array $snapshot) => self::pruneSong($snapshot, $songId))
            ->all();

        return $state;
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
}
