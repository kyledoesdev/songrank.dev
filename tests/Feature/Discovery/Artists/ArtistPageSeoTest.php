<?php

use App\Models\ApplicationDashboard;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\get;

beforeEach(function () {
    ApplicationDashboard::query()->firstOrFail()->update(['min_artist_page_rankings' => 2]);
});

describe('artist page head', function () {
    it('points the canonical at the address with the slug', function () {
        $artist = artistWithPublishedPage();

        get($artist->pageRoute())
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$artist->pageRoute().'"', escape: false);
    });

    it('fits the title and description lengths search results show', function (string $name) {
        $artist = artistWithPublishedPage($name);

        $response = get($artist->pageRoute())->assertOk();

        expect(mb_strlen(seoTitle($response)))->toBeBetween(30, 60)
            ->and(seoDescriptions($response))->toHaveCount(1)
            ->and(mb_strlen(seoDescriptions($response)[0]))->toBeBetween(110, 160);
    })->with(['a short name' => 'Mitski', 'a very long name' => str_repeat('a', 80)]);

    it('describes the artist and their songs', function () {
        config()->set('artist-pages.page.seo_schema_tracks', 3);
        $artist = artistWithPublishedPage(titles: expectedSongTitles(5));

        $graph = artistPageGraph(get($artist->pageRoute())->assertOk());

        expect($graph->pluck('@type')->all())->toContain('MusicGroup', 'ItemList', 'BreadcrumbList')
            ->and($graph->firstWhere('@type', 'ItemList')['itemListElement'])->toHaveCount(min(5, config('artist-pages.page.seo_schema_tracks')));
    });

    it('never claims a rating', function () {
        $artist = artistWithPublishedPage();

        $response = get($artist->pageRoute())->assertOk();

        expect(artistPageGraph($response)->firstWhere('@type', 'ItemList'))->not->toBeNull()
            ->and(json_encode(seoSchemas($response)))->not->toContain('aggregateRating');
    });
});

/**
 * @return Collection<int, array<string, mixed>>
 */
function artistPageGraph(TestResponse $response): Collection
{
    return collect(seoSchemas($response));
}
