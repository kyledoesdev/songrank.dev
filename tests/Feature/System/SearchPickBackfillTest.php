<?php

use App\Enums\CrateEntityType;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\SearchedEntity;
use App\Models\SearchPick;
use App\Models\Tierlist;
use App\Models\User;

describe('seeding picks from existing records', function () {
    it('counts each ranking as a pick of its source, dated when it was made', function () {
        $artist = Artist::factory()->createOne();
        $playlist = Playlist::factory()->createOne();

        Ranking::factory()->artist($artist)->count(2)->create(['created_at' => '2026-03-01 12:00:00']);
        Ranking::factory()->playlist($playlist)->createOne();

        runSearchPickBackfill();

        expect(picksOfEntity('artist', $artist->artist_id))->toBe(2)
            ->and(picksOfEntity('playlist', $playlist->playlist_id))->toBe(1)
            ->and(SearchPick::query()->pluck('domain')->unique()->all())->toBe([CrateEntityType::RANKING])
            ->and(SearchedEntity::query()->where('spotify_id', $artist->artist_id)->sole()->picks()->pluck('created_at')->map->toDateString()->unique()->all())
            ->toBe(['2026-03-01']);
    });

    it('carries the name and cover over from the local record', function () {
        $album = Album::factory()->createOne();

        Review::factory()->createOne(['subject_id' => $album->getKey()]);

        runSearchPickBackfill();

        expect(SearchedEntity::query()->sole())
            ->entity_type->toBe('album')
            ->spotify_id->toBe($album->album_id)
            ->name->toBe($album->name)
            ->cover->toBe($album->cover)
            ->and(SearchPick::query()->sole()->domain)->toBe(CrateEntityType::REVIEW);
    });

    it('counts a tier list built from a source once, and one built by hand per entry', function () {
        $source = Artist::factory()->createOne();

        $fromSource = Tierlist::factory()->fromArtist($source)->complete()->createOne();
        $byHand = Tierlist::factory()->complete()->createOne();

        runSearchPickBackfill();

        $handPicked = $byHand->items()->pluck('entryable_id');

        expect(picksOfEntity('artist', $source->artist_id))->toBe(1)
            ->and(SearchPick::query()->where('domain', CrateEntityType::TIERLIST)->count())->toBe(1 + $handPicked->count())
            ->and($fromSource->items()->count())->toBeGreaterThan(0);
    });

    it('leaves deleted records out', function () {
        $kept = Ranking::factory()->createOne();
        $deleted = Ranking::factory()->createOne();
        $deleted->delete();

        runSearchPickBackfill();

        expect(picksOfEntity('artist', $kept->source->artist_id))->toBe(1)
            ->and(picksOfEntity('artist', $deleted->source->artist_id))->toBe(0);
    });

    it('leaves a user with nothing made with nothing counted', function () {
        User::factory()->createOne();

        runSearchPickBackfill();

        expect(SearchPick::query()->exists())->toBeFalse()
            ->and(SearchedEntity::query()->exists())->toBeFalse();
    });
});

function runSearchPickBackfill(): void
{
    (require database_path('migrations/2026_12_02_035926_seed_search_picks_from_existing_records.php'))->up();
}

function picksOfEntity(string $entityType, string $spotifyId): int
{
    return SearchPick::query()
        ->whereRelation('entity', 'entity_type', $entityType)
        ->whereRelation('entity', 'spotify_id', $spotifyId)
        ->count();
}
