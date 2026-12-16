<?php

use App\Enums\ReviewType;
use App\Models\Album;
use App\Models\ApplicationDashboard;
use App\Models\Artist;
use App\Models\ArtistPage;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\Tierlist;
use App\Models\TierlistItem;
use App\Models\Track;
use App\Models\User;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;

describe('marking pages stale', function () {
    it('flags the artist when one of their rankings is finished', function () {
        $artist = Artist::factory()->createOne();
        $ranking = Ranking::factory()->artist($artist)->createOne();
        freshArtistPage($artist);

        $ranking->update(['is_ranked' => true, 'completed_at' => now()]);

        expect(isArtistPageStale($artist))->toBeTrue();
    });

    it('flags the artist when a ranking goes private, is deleted or comes back', function (Closure $change) {
        $artist = Artist::factory()->createOne();
        $ranking = publicArtistRanking($artist, ['One', 'Two']);
        freshArtistPage($artist);

        $change($ranking);

        expect(isArtistPageStale($artist))->toBeTrue();
    })->with([
        'made private' => [fn (Ranking $ranking) => $ranking->update(['is_public' => false])],
        'deleted' => [fn (Ranking $ranking) => $ranking->delete()],
        'restored' => [function (Ranking $ranking) {
            $ranking->delete();
            freshArtistPage($ranking->source);
            $ranking->restore();
        }],
    ]);

    it('leaves the page alone when nothing that counts changed', function () {
        $artist = Artist::factory()->createOne();
        $ranking = publicArtistRanking($artist, ['One', 'Two'])->fresh();
        freshArtistPage($artist);

        $ranking->update(['name' => 'Renamed']);

        expect(isArtistPageStale($artist))->toBeFalse();
    });

    it('flags every artist on a tier list and the artist it was built from', function () {
        $source = Artist::factory()->createOne();
        $entry = Artist::factory()->createOne();
        $tierlist = Tierlist::factory()->fromArtist($source)->createOne();
        TierlistItem::factory()->inTier($tierlist->bank)->create([
            'entryable_type' => $entry->getMorphClass(),
            'entryable_id' => $entry->getKey(),
        ]);
        freshArtistPage($source);
        freshArtistPage($entry);

        $tierlist->update(['is_complete' => true, 'completed_at' => now()]);

        expect(isArtistPageStale($source))->toBeTrue()
            ->and(isArtistPageStale($entry))->toBeTrue();
    });

    it('flags the artist behind a reviewed album', function () {
        $artist = Artist::factory()->createOne();
        $review = Review::factory()->ofType(ReviewType::ALBUM)->create([
            'subject_id' => Album::factory()->for($artist),
        ]);
        freshArtistPage($artist);

        $review->update(['is_published' => true, 'published_at' => now()]);

        expect(isArtistPageStale($artist))->toBeTrue();
    });

    it('flags nobody for a playlist ranking', function () {
        $ranking = Ranking::factory()->playlist()->createOne();

        $ranking->update(['is_ranked' => true, 'is_public' => true]);

        expect(ArtistPage::query()->count())->toBe(0)
            ->and(Ranking::query()->whereKey($ranking->getKey())->public()->completed()->exists())->toBeTrue();
    });
});

describe('rebuilding', function () {
    it('counts the public tier lists and reviews about the artist', function () {
        $artist = Artist::factory()->createOne();

        publicCompletedTierlist()->source()->associate($artist)->save();
        $withEntry = publicCompletedTierlist();
        TierlistItem::factory()->inTier($withEntry->bank)->create([
            'entryable_type' => $artist->getMorphClass(),
            'entryable_id' => $artist->getKey(),
        ]);
        publicCompletedTierlist();

        publicPublishedReview(['type' => ReviewType::ARTIST->value, 'subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey(), 'stars' => 8]);
        publicPublishedReview(['type' => ReviewType::ARTIST->value, 'subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey(), 'stars' => 6]);
        publicPublishedReview(['subject_id' => Album::factory()->for($artist), 'stars' => 1]);
        publicPublishedReview(['type' => ReviewType::TRACK->value, 'subject_type' => (new Track)->getMorphClass(), 'subject_id' => Track::factory()->for($artist)]);
        publicPublishedReview();
        Review::factory()->published()->create(['type' => ReviewType::ARTIST->value, 'subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey()]);

        $page = rebuiltArtistPage($artist);

        expect($page->public_tierlists_count)->toBe(2)
            ->and($page->public_reviews_count)->toBe(4)
            ->and($page->average_review_stars)->toBe(7.0)
            ->and($page->public_rankings_count)->toBe(0);
    });

    it('counts every ranking, and each person behind them once', function () {
        $artist = Artist::factory()->createOne();
        $fan = User::factory()->createOne();

        publicArtistRanking($artist, ['One', 'Two'], ['user_id' => $fan->getKey()]);
        publicArtistRanking($artist, ['Three', 'Four'], ['user_id' => $fan->getKey()]);
        publicArtistRanking($artist, ['One', 'Two']);
        publicPublishedReview(['type' => ReviewType::ARTIST->value, 'subject_type' => $artist->getMorphClass(), 'subject_id' => $artist->getKey(), 'user_id' => $fan->getKey()]);

        $page = rebuiltArtistPage($artist);

        expect($page->public_rankings_count)->toBe(3)
            ->and($page->contributors_count)->toBe(2);
    });

    it('records the insights the rankings support', function () {
        config()->set('artist-pages.insights.trending.min_rankings', 1);
        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ['One', 'Two']);

        expect(rebuiltArtistPage($artist)->insights)->not->toBeEmpty();
    });

    it('takes the page away once nothing public is left', function () {
        $artist = Artist::factory()->createOne();
        $ranking = publicArtistRanking($artist, ['One', 'Two']);

        expect(rebuiltArtistPage($artist))->not->toBeNull();

        $ranking->update(['is_public' => false]);

        expect(rebuiltArtistPage($artist))->toBeNull()
            ->and($artist->page()->exists())->toBeFalse();
    });

    it('never builds a page for a podcast', function () {
        $podcast = Artist::factory()->createOne(['is_podcast' => true]);
        publicArtistRanking($podcast, ['Episode One', 'Episode Two']);

        expect(rebuiltArtistPage($podcast))->toBeNull();
    });

    it('clears the stale flag once built', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);

        travel(1)->minute();

        expect(rebuiltArtistPage($artist)->stale_at)->toBeNull();
    });
});

describe('directory stats', function () {
    it('stores how closely the rankings agree', function () {
        $artist = Artist::factory()->createOne();
        collect(range(1, 3))->each(fn () => publicArtistRanking($artist, ['One', 'Two', 'Three', 'Four']));

        expect(rebuiltArtistPage($artist)->agreement)->toBeGreaterThan(0.9);
    });

    it('leaves agreement empty when the rankings share too few songs to compare', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);

        expect(rebuiltArtistPage($artist)->agreement)->toBeNull();
    });

    it('counts only the people who ranked as rankers', function () {
        $artist = Artist::factory()->createOne();
        $fan = User::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two'], ['user_id' => $fan->getKey()]);
        publicArtistRanking($artist, ['One', 'Two'], ['user_id' => $fan->getKey()]);
        publicCompletedTierlist(['source_type' => $artist->getMorphClass(), 'source_id' => $artist->getKey()]);

        $page = rebuiltArtistPage($artist);

        expect($page->rankers_count)->toBe(1)
            ->and($page->contributors_count)->toBe(2);
    });
});

describe('the rebuild command', function () {
    it('rebuilds only the stale pages', function () {
        $stale = Artist::factory()->createOne();
        $fresh = Artist::factory()->createOne();
        publicArtistRanking($stale, ['One', 'Two']);
        publicArtistRanking($fresh, ['One', 'Two']);
        freshArtistPage($fresh);

        travel(1)->minute();
        artisan('artist-pages:rebuild')->assertSuccessful();

        expect($stale->page->public_rankings_count)->toBe(1)
            ->and($stale->page->stale_at)->toBeNull()
            ->and($fresh->page->public_rankings_count)->toBe(0);
    });

    it('rebuilds every artist with a public record when asked to', function () {
        $artist = Artist::factory()->createOne();
        publicArtistRanking($artist, ['One', 'Two']);
        ArtistPage::query()->delete();

        artisan('artist-pages:rebuild', ['--all' => true])->assertSuccessful();

        expect($artist->page->public_rankings_count)->toBe(1);
    });
});

describe('publishing', function () {
    it('publishes pages once they reach the ranking threshold in App Settings', function () {
        ApplicationDashboard::query()->firstOrFail()->update(['min_artist_page_rankings' => 3]);

        $thin = ArtistPage::factory()->createOne(['public_rankings_count' => 2]);
        $full = ArtistPage::factory()->createOne(['public_rankings_count' => 3]);

        expect(ArtistPage::query()->published()->pluck('id')->all())->toBe([$full->getKey()])
            ->and($full->isPublished())->toBeTrue()
            ->and($thin->isPublished())->toBeFalse();

        ApplicationDashboard::query()->firstOrFail()->update(['min_artist_page_rankings' => 2]);

        expect(ArtistPage::query()->published()->pluck('id')->all())->toEqualCanonicalizing([$thin->getKey(), $full->getKey()]);
    });
});

/**
 * A page built and up to date, with counts left at zero so a rebuild shows.
 */
function freshArtistPage(Artist $artist): ArtistPage
{
    return ArtistPage::query()->updateOrCreate(['artist_id' => $artist->getKey()], [
        'public_rankings_count' => 0,
        'stale_at' => null,
    ]);
}

function isArtistPageStale(Artist $artist): bool
{
    return ArtistPage::query()->where('artist_id', $artist->getKey())->stale()->exists();
}
