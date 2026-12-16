<?php

use App\Enums\Artists\ArtistShelf;
use App\Livewire\Artists\Shelf;
use App\Models\ApplicationDashboard;
use App\Models\Artist;
use App\Models\ArtistPage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

describe('shelves', function () {
    it('puts the most ranked artists first', function () {
        $min = ApplicationDashboard::minArtistPageRankings();
        $middle = ArtistPage::factory()->createOne(['public_rankings_count' => $min + 2]);
        $top = ArtistPage::factory()->createOne(['public_rankings_count' => $min + 9]);
        $bottom = ArtistPage::factory()->createOne(['public_rankings_count' => $min]);

        expect(artistShelf(ArtistShelf::MOST_RANKED)->instance()->pages->modelKeys())
            ->toBe([$top->getKey(), $middle->getKey(), $bottom->getKey()]);
    });

    it('keeps only pages ranked within the fresh window, newest first', function () {
        $days = config('artist-pages.directory.fresh_days');
        $older = ArtistPage::factory()->published()->createOne(['last_ranked_at' => now()->subDays($days - 1)]);
        $newer = ArtistPage::factory()->published()->createOne(['last_ranked_at' => now()->subDay()]);
        $stale = ArtistPage::factory()->published()->createOne(['last_ranked_at' => now()->subDays($days + 1)]);

        expect(artistShelf(ArtistShelf::FRESH)->instance()->pages->modelKeys())
            ->toBe([$newer->getKey(), $older->getKey()])
            ->not->toContain($stale->getKey());
    });

    it('keeps only comparable pages on the divided shelf, least agreement first', function () {
        $enough = ['public_rankings_count' => config('artist-pages.directory.agreement_min_rankings')];
        $split = ArtistPage::factory()->withAgreement(0.1)->createOne($enough);
        $agreed = ArtistPage::factory()->withAgreement(0.8)->createOne($enough);
        $unknown = ArtistPage::factory()->createOne($enough);
        $tooFew = ArtistPage::factory()->published()->withAgreement(0.0)->createOne(['public_rankings_count' => $enough['public_rankings_count'] - 1]);

        expect(artistShelf(ArtistShelf::DIVIDED)->instance()->pages->modelKeys())
            ->toBe([$split->getKey(), $agreed->getKey()])
            ->not->toContain($unknown->getKey())
            ->not->toContain($tooFew->getKey());
    })->skip(fn () => config('artist-pages.directory.agreement_min_rankings') - 1 < ApplicationDashboard::minArtistPageRankings(), 'needs room between the two thresholds');

    it('leaves unpublished, deleted and podcast artists off', function () {
        $shown = ArtistPage::factory()->published()->createOne();
        $unpublished = ArtistPage::factory()->createOne(['public_rankings_count' => ApplicationDashboard::minArtistPageRankings() - 1]);
        $deleted = ArtistPage::factory()->published()->createOne();
        $deleted->artist->delete();
        $podcast = ArtistPage::factory()->published()->for(Artist::factory()->state(['is_podcast' => true]))->createOne();

        expect(artistShelf(ArtistShelf::MOST_RANKED)->instance()->pages->modelKeys())
            ->toBe([$shown->getKey()]);
    });

    it('loads more up to the cap', function () {
        config()->set('artist-pages.directory.shelf_per_page', 2);
        config()->set('artist-pages.directory.shelf_cap', 3);
        ArtistPage::factory()->published()->count(5)->create();

        $shelf = artistShelf(ArtistShelf::MOST_RANKED)->assertSeeHtml('wire:click="loadMore"');

        expect($shelf->instance()->pages)->toHaveCount(2);

        $shelf->call('loadMore')->call('loadMore');

        expect($shelf->instance()->pages)->toHaveCount(3)
            ->and($shelf->instance()->canLoadMore)->toBeFalse();

        $shelf->assertDontSeeHtml('wire:click="loadMore"');
    });

    it('links See all to the matching list', function (ArtistShelf $shelf) {
        ArtistPage::factory()->published()->withAgreement(0.1)->createOne([
            'public_rankings_count' => max(ApplicationDashboard::minArtistPageRankings(), config('artist-pages.directory.agreement_min_rankings')),
            'last_ranked_at' => now(),
        ]);

        artistShelf($shelf)->assertSeeHtml('href="'.e($shelf->seeAllUrl()).'"');
    })->with(ArtistShelf::cases());

    it('renders nothing for an empty shelf', function () {
        artistShelf(ArtistShelf::MOST_RANKED)->assertDontSeeHtml('wire:key="shelf-');

        ArtistPage::factory()->published()->createOne();

        artistShelf(ArtistShelf::MOST_RANKED)->assertSeeHtml('wire:key="shelf-');
    });

    it('runs the same queries however many posters it shows', function () {
        ArtistPage::factory()->published()->count(3)->create();
        $few = queriesRunBy(fn () => artistShelf(ArtistShelf::MOST_RANKED)->html());

        ArtistPage::factory()->published()->count(7)->create();

        expect(queriesRunBy(fn () => artistShelf(ArtistShelf::MOST_RANKED)->html()))->toBe($few);
    });
});

function artistShelf(ArtistShelf $shelf): Testable
{
    return Livewire::test(Shelf::class, ['shelf' => $shelf]);
}
