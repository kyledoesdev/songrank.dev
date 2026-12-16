<?php

use App\Enums\Artists\ArtistChartCard;
use App\Enums\Artists\ChartPeriod;
use App\Livewire\Artists\Chart;
use App\Livewire\Artists\ChartCard;
use App\Models\ApplicationDashboard;
use App\Models\ArtistPage;
use Livewire\Livewire;

describe('the artist chart', function () {
    it('orders all time by rankings', function () {
        $min = ApplicationDashboard::minArtistPageRankings();
        $second = ArtistPage::factory()->createOne(['public_rankings_count' => $min + 1]);
        $first = ArtistPage::factory()->createOne(['public_rankings_count' => $min + 4]);

        expect(Livewire::test(Chart::class)->instance()->pages->modelKeys())->toBe([$first->getKey(), $second->getKey()]);
    });

    it('orders this month by rankings this month, leaving out quiet artists', function () {
        $second = ArtistPage::factory()->published()->rankedThisMonth(1)->createOne();
        $first = ArtistPage::factory()->published()->rankedThisMonth(3)->createOne();
        $quiet = ArtistPage::factory()->published()->createOne();

        $pages = Livewire::test(Chart::class)
            ->call('setPeriod', ChartPeriod::THIS_MONTH->value)
            ->instance()
            ->pages
            ->modelKeys();

        expect($pages)->toBe([$first->getKey(), $second->getKey()])->not->toContain($quiet->getKey());
    });

    it('reads the period from the address', function () {
        Livewire::withQueryParams(['period' => ChartPeriod::THIS_MONTH->value])
            ->test(Chart::class)
            ->assertSet('period', ChartPeriod::THIS_MONTH);
    });

    it('feeds each row the last months of rankings, oldest first', function () {
        $months = collect(range(1, 12))->map(fn (int $number) => ['date' => now()->subMonthsNoOverflow(12 - $number)->startOfMonth()->toDateString(), 'rankings' => $number]);
        $page = ArtistPage::factory()->published()->createOne(['monthly_rankings' => $months->all()]);

        expect(Livewire::test(Chart::class)->instance()->bars($page))
            ->toBe($months->pluck('rankings')->take(-config('artist-pages.directory.chart_bars'))->values()->all());
    });

    it('loads more up to the cap', function () {
        config()->set('artist-pages.directory.chart_per_page', 2);
        config()->set('artist-pages.directory.chart_cap', 3);
        ArtistPage::factory()->published()->count(5)->create();

        $chart = Livewire::test(Chart::class)->assertSeeHtml('wire:click="loadMore"');

        $chart->call('loadMore')->call('loadMore');

        expect($chart->instance()->pages)->toHaveCount(3);
        $chart->assertDontSeeHtml('wire:click="loadMore"');
    });

    it('keeps its queries flat as rows grow', function () {
        ArtistPage::factory()->published()->count(2)->create();
        $few = queriesRunBy(fn () => Livewire::test(Chart::class)->html());

        ArtistPage::factory()->published()->count(6)->create();

        expect(queriesRunBy(fn () => Livewire::test(Chart::class)->html()))->toBe($few);
    });
});

describe('chart cards', function () {
    it('lists artists ranked this month as trending, most first', function () {
        $second = ArtistPage::factory()->published()->rankedThisMonth(2)->createOne();
        $first = ArtistPage::factory()->published()->rankedThisMonth(6)->createOne();
        $quiet = ArtistPage::factory()->published()->createOne();

        expect(chartCardPages(ArtistChartCard::TRENDING))->toBe([$first->getKey(), $second->getKey()])->not->toContain($quiet->getKey());
    });

    it('orders agreed and split by agreement, comparable pages only', function () {
        $enough = ['public_rankings_count' => max(ApplicationDashboard::minArtistPageRankings(), config('artist-pages.directory.agreement_min_rankings'))];
        $split = ArtistPage::factory()->withAgreement(0.1)->createOne($enough);
        $agreed = ArtistPage::factory()->withAgreement(0.9)->createOne($enough);
        $unknown = ArtistPage::factory()->createOne($enough);

        expect(chartCardPages(ArtistChartCard::AGREED))->toBe([$agreed->getKey(), $split->getKey()])
            ->and(chartCardPages(ArtistChartCard::SPLIT))->toBe([$split->getKey(), $agreed->getKey()])
            ->not->toContain($unknown->getKey());
    });

    it('never shows the agreement figure', function (ArtistChartCard $card) {
        $page = ArtistPage::factory()->published()->rankedThisMonth(4)->withAgreement(0.42)->createOne();

        expect($card->figure($page))->toBeIn([$page->rankings_this_month, $page->public_rankings_count]);
    })->with(ArtistChartCard::cases());
});

/**
 * @return list<int>
 */
function chartCardPages(ArtistChartCard $card): array
{
    return Livewire::test(ChartCard::class, ['card' => $card])->instance()->pages->modelKeys();
}
