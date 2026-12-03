<?php

namespace App\Actions\Searches;

use App\Enums\CrateEntityType;
use App\Models\SearchedEntity;
use App\Models\SearchPick;

final class RecordSearchPick
{
    /**
     * Count one pick of a search result. The entity row is shared across every kind
     * of record, so its name and cover follow whatever Spotify last returned, and an
     * artist's release count only moves when a discography load measured it.
     *
     * @param  array{id: string, name: string, cover?: ?string}  $result
     */
    public function handle(CrateEntityType $domain, string $entityType, array $result, ?int $releaseCount = null): void
    {
        $update = ['name', 'cover', 'updated_at'];

        if (! is_null($releaseCount)) {
            $update[] = 'release_count';
        }

        SearchedEntity::query()->upsert([[
            'entity_type' => $entityType,
            'spotify_id' => $result['id'],
            'name' => $result['name'],
            'cover' => $result['cover'] ?? null,
            'release_count' => $releaseCount,
            'created_at' => now(),
            'updated_at' => now(),
        ]], uniqueBy: ['entity_type', 'spotify_id'], update: $update);

        SearchPick::query()->create([
            'searched_entity_id' => SearchedEntity::query()
                ->where('entity_type', $entityType)
                ->where('spotify_id', $result['id'])
                ->value('id'),
            'domain' => $domain,
        ]);
    }
}
