<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every ranking, tier list and review already made stands for one pick of what it was
 * built from, dated when the record was made. A tier list built from an artist or a
 * playlist counts its source once; one assembled entry by entry counts each entry.
 */
return new class extends Migration
{
    /**
     * @var array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    private const array ENTITY_TABLES = [
        'artist' => ['artists', 'artist_id', 'artist_name', 'artist_img'],
        'album' => ['albums', 'album_id', 'name', 'cover'],
        'track' => ['tracks', 'track_id', 'name', 'cover'],
        'playlist' => ['playlists', 'playlist_id', 'name', 'cover'],
        'show' => ['shows', 'show_id', 'name', 'cover'],
    ];

    public function up(): void
    {
        DB::transaction(function () {
            foreach (self::ENTITY_TABLES as $type => [$table, $spotifyColumn, $nameColumn, $coverColumn]) {
                $this->seedEntities($type, $table, $spotifyColumn, $nameColumn, $coverColumn);
                $this->seedPicks($type, $table, $spotifyColumn);
            }
        });
    }

    /**
     * Picks recorded after this ran cannot be told apart from the seeded ones.
     */
    public function down(): void
    {
        DB::table('search_picks')->delete();
        DB::table('searched_entities')->delete();
    }

    private function seedEntities(string $type, string $table, string $spotifyColumn, string $nameColumn, string $coverColumn): void
    {
        DB::table('searched_entities')->insertOrIgnoreUsing(
            ['entity_type', 'spotify_id', 'name', 'cover', 'created_at', 'updated_at'],
            DB::table($table)
                ->selectRaw("? as entity_type, {$spotifyColumn}, {$nameColumn}, {$coverColumn}, ? as created_at, ? as updated_at", [$type, now(), now()])
                ->whereIn('id', $this->picksOf($type)->select('local_id'))
        );
    }

    private function seedPicks(string $type, string $table, string $spotifyColumn): void
    {
        DB::table('search_picks')->insertUsing(
            ['searched_entity_id', 'domain', 'created_at'],
            $this->picksOf($type)
                ->join($table, "{$table}.id", '=', 'picks.local_id')
                ->join('searched_entities', function ($join) use ($type, $table, $spotifyColumn) {
                    $join->on('searched_entities.spotify_id', '=', "{$table}.{$spotifyColumn}")
                        ->where('searched_entities.entity_type', '=', $type);
                })
                ->select('searched_entities.id', 'picks.domain', 'picks.created_at')
        );
    }

    /**
     * One row per existing pick of this type: the local model id, the kind of record
     * it was made for, and when.
     */
    private function picksOf(string $type): Builder
    {
        $rankings = DB::table('rankings')
            ->selectRaw('source_id as local_id, ? as domain, created_at', ['ranking'])
            ->where('type', $type)
            ->whereNull('deleted_at');

        $reviews = DB::table('reviews')
            ->selectRaw('subject_id as local_id, ? as domain, created_at', ['review'])
            ->where('subject_type', $type)
            ->whereNull('deleted_at');

        $tierlistSources = DB::table('tierlists')
            ->selectRaw('source_id as local_id, ? as domain, created_at', ['tierlist'])
            ->where('source_type', $type)
            ->whereNull('deleted_at');

        $tierlistEntries = DB::table('tierlist_items')
            ->join('tierlists', 'tierlists.id', '=', 'tierlist_items.tierlist_id')
            ->selectRaw('tierlist_items.entryable_id as local_id, ? as domain, tierlist_items.created_at', ['tierlist'])
            ->where('tierlist_items.entryable_type', $type)
            ->whereNull('tierlists.source_type')
            ->whereNull('tierlists.deleted_at');

        return DB::query()->fromSub(
            $rankings->unionAll($reviews)->unionAll($tierlistSources)->unionAll($tierlistEntries),
            'picks'
        );
    }
};
