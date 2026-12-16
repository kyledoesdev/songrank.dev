<?php

use App\Enums\CrateEntityType;
use App\Enums\RankingType;
use App\Enums\ReviewType;
use App\Enums\TierlistType;
use App\Livewire\Artists\ArtistRecords;
use App\Models\Album;
use App\Models\Artist;
use App\Models\ArtistPage;
use App\Models\Ranking;
use App\Models\TierlistItem;
use App\Models\Track;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

describe('records on an artist page', function () {
    it('shows only the public, finished rankings of the artist', function () {
        $artist = Artist::factory()->createOne();
        $shown = publicArtistRanking($artist, ['One', 'Two']);
        $private = publicArtistRanking($artist, ['One', 'Two'], ['is_public' => false]);
        $unfinished = publicArtistRanking($artist, ['One', 'Two'], ['is_ranked' => false, 'completed_at' => null]);
        $deleted = publicArtistRanking($artist, ['One', 'Two']);
        $deleted->delete();
        $otherArtist = publicArtistRanking(Artist::factory()->createOne(), ['One', 'Two']);
        $playlist = Ranking::factory()->playlist()->createOne(['is_public' => true, 'is_ranked' => true, 'completed_at' => now()]);

        $records = artistRecords($artist, CrateEntityType::RANKING)->instance()->records->modelKeys();

        expect($records)->toContain($shown->getKey())
            ->not->toContain($private->getKey())
            ->not->toContain($unfinished->getKey())
            ->not->toContain($deleted->getKey())
            ->not->toContain($otherArtist->getKey())
            ->not->toContain($playlist->getKey());
    });

    it('leads with the typical ranking', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two', 'Three', 'Four'], ['completed_at' => now()->subDays(2)]);
        publicArtistRanking($artist, ['One', 'Two', 'Three', 'Four'], ['completed_at' => now()->subDay()]);
        publicArtistRanking($artist, ['Four', 'Three', 'Two', 'One']);

        $page = rebuiltArtistPage($artist);

        expect($page->typical_ranking_id)->not->toBeNull()
            ->and(artistRecords($artist, CrateEntityType::RANKING)->instance()->records->first()->getKey())->toBe($page->typical_ranking_id);
    });

    it('shows tier lists built from the artist or holding them as an entry', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);
        $builtFrom = publicCompletedTierlist();
        $builtFrom->source()->associate($artist)->save();
        $withEntry = publicCompletedTierlist();
        TierlistItem::factory()->inTier($withEntry->bank)->create([
            'entryable_type' => $artist->getMorphClass(),
            'entryable_id' => $artist->getKey(),
        ]);
        $unrelated = publicCompletedTierlist();

        expect(artistRecords($artist, CrateEntityType::TIERLIST)->instance()->records->modelKeys())
            ->toEqualCanonicalizing([$builtFrom->getKey(), $withEntry->getKey()])
            ->not->toContain($unrelated->getKey());
    });

    it('shows reviews of the artist, their albums and their tracks', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);
        $album = Album::factory()->createOne(['artist_id' => $artist->getKey()]);
        $track = Track::factory()->createOne(['artist_id' => $artist->getKey()]);

        $reviews = collect([
            [ReviewType::ARTIST, $artist],
            [ReviewType::ALBUM, $album],
            [ReviewType::TRACK, $track],
        ])->map(fn (array $subject) => publicPublishedReview([
            'type' => $subject[0]->value,
            'subject_type' => $subject[1]->getMorphClass(),
            'subject_id' => $subject[1]->getKey(),
        ]));
        $unrelated = publicPublishedReview();

        expect(artistRecords($artist, CrateEntityType::REVIEW)->instance()->records->modelKeys())
            ->toEqualCanonicalizing($reviews->map->getKey()->all())
            ->not->toContain($unrelated->getKey());
    });

    it('loads more up to the cap', function () {
        config()->set('artist-pages.page.records_per_page', 2);
        config()->set('artist-pages.page.records_cap', 3);
        $artist = Artist::factory()->createOne();
        collect(range(1, 5))->each(fn () => publicArtistRanking($artist, ['One', 'Two']));

        $component = artistRecords($artist, CrateEntityType::RANKING);

        expect($component->instance()->records)->toHaveCount(2);
        $component->assertSeeHtml('wire:click="loadMore"');

        $component->call('loadMore');

        expect($component->instance()->records)->toHaveCount(3);
        $component->assertDontSeeHtml('wire:click="loadMore"');

        $component->call('loadMore');

        expect($component->instance()->records)->toHaveCount(3);
    });

    it('renders nothing for a kind the artist has none of', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);

        artistRecords($artist, CrateEntityType::RANKING)->assertSeeHtml('wire:key="ranking-');
        artistRecords($artist, CrateEntityType::REVIEW)->assertDontSeeHtml('wire:key="review-');
    });

    it('keeps its queries flat as the records grow', function () {
        $few = Artist::factory()->createOne();
        publicArtistRanking($few, ['One', 'Two']);
        $many = Artist::factory()->createOne();
        collect(range(1, 4))->each(fn () => publicArtistRanking($many, ['One', 'Two']));

        $render = fn (ArtistPage $page) => fn () => Livewire::test(ArtistRecords::class, ['page' => $page, 'kind' => CrateEntityType::RANKING])->html();

        expect(queriesRunBy($render(rebuiltArtistPage($many))))->toBe(queriesRunBy($render(rebuiltArtistPage($few))));
    });
});

describe('when there are none yet', function () {
    it('invites the first one of its kind', function (CrateEntityType $kind, Closure $create) {
        $artist = Artist::factory()->createOne();

        $kind === CrateEntityType::REVIEW
            ? publicArtistRanking($artist, ['One', 'Two'])
            : publicPublishedReview(['subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey()]);

        artistRecords($artist, $kind)
            ->assertSeeHtml('data-artist-records-create')
            ->assertSeeHtml('href="'.e($create($artist)).'"');
    })->with([
        'rankings' => [CrateEntityType::RANKING, fn (Artist $artist) => route('rankings.create', ['type' => RankingType::ARTIST->value, 'artist' => $artist->artist_id])],
        'tier lists' => [CrateEntityType::TIERLIST, fn () => route('tierlists.create', ['type' => TierlistType::ARTIST->value])],
        'reviews' => [CrateEntityType::REVIEW, fn () => route('reviews.create', ['type' => ReviewType::ARTIST->value])],
    ]);

    it('drops the invitation once there is one', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);
        publicPublishedReview(['subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey()]);

        artistRecords($artist, CrateEntityType::REVIEW)->assertDontSeeHtml('data-artist-records-create');
        artistRecords($artist, CrateEntityType::RANKING)->assertDontSeeHtml('data-artist-records-create');
    });
});

function artistRecords(Artist $artist, CrateEntityType $kind): Testable
{
    $page = rebuiltArtistPage($artist);

    return Livewire::test(ArtistRecords::class, ['page' => $page, 'kind' => $kind]);
}
