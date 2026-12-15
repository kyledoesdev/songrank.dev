<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sorting states used to copy the whole song list onto every task, keep every segment
 * a merge had already used up, and hold a full copy of the state per undo step. This
 * moves each saved state to the slim shape: the list once under `ids`, only the
 * segments still in play, and no undo history, since the old snapshots can't be
 * replayed against the new shape.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ranking_sorting_states')
            ->whereNotNull('sorting_state')
            ->select(['id', 'sorting_state'])
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $state = json_decode($row->sorting_state, true);

                    if (! is_array($state) || array_key_exists('ids', $state)) {
                        continue;
                    }

                    DB::table('ranking_sorting_states')
                        ->where('id', $row->id)
                        ->update(['sorting_state' => json_encode($this->slimmed($state))]);
                }
            });
    }

    /**
     * The old shape can't be rebuilt from the slim one.
     */
    public function down(): void {}

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function slimmed(array $state): array
    {
        $tasks = [...($state['stack'] ?? []), $state['current_merge'] ?? []];
        $withoutIds = fn (array $task): array => collect($task)->except('ids')->all();

        $segments = $state['completed_segments'] ?? [];

        foreach (array_keys($segments) as $key) {
            [$start, $end] = array_map('intval', explode('-', (string) $key));

            if ($start === $end) {
                continue;
            }

            $mid = intval(($start + $end) / 2);
            unset($segments["{$start}-{$mid}"], $segments[($mid + 1)."-{$end}"]);
        }

        return [
            ...$state,
            'ids' => collect($tasks)->first(fn (array $task) => array_key_exists('ids', $task))['ids'] ?? [],
            'stack' => collect($state['stack'] ?? [])->map($withoutIds)->all(),
            'current_merge' => filled($state['current_merge'] ?? null) ? $withoutIds($state['current_merge']) : null,
            'completed_segments' => $segments,
            'decision_history' => [],
        ];
    }
};
