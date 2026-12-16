<?php

use App\Enums\Artists\ArtistDirectorySort;
use App\Livewire\Artists\AllArtists;
use App\Models\ApplicationDashboard;
use App\Models\Artist;
use App\Models\ArtistPage;
use Livewire\Livewire;

describe('all artists', function () {
    it('orders by each sort chip', function (ArtistDirectorySort $sort, Closure $expected) {
        $min = max(ApplicationDashboard::minArtistPageRankings(), config('artist-pages.directory.agreement_min_rankings'));
        $pages = collect([
            ['Beta', $min + 1, now()->subDays(3), 0.9],
            ['Alpha', $min + 5, now()->subDays(1), 0.2],
            ['Gamma', $min, now()->subDays(2), 0.5],
        ])->mapWithKeys(fn (array $row) => [$row[0] => ArtistPage::factory()
            ->for(Artist::factory()->state(['artist_name' => $row[0]]))
            ->withAgreement($row[3])
            ->createOne(['public_rankings_count' => $row[1], 'last_ranked_at' => $row[2]])]);

        Livewire::withQueryParams(['sort' => $sort->value])
            ->test(AllArtists::class)
            ->assertSet('sort', $sort)
            ->tap(fn ($component) => expect($component->instance()->pages->modelKeys())
                ->toBe(collect($expected())->map(fn (string $name) => $pages[$name]->getKey())->all()));
    })->with([
        'most ranked' => [ArtistDirectorySort::MOST_RANKED, fn () => ['Alpha', 'Beta', 'Gamma']],
        'recently ranked' => [ArtistDirectorySort::RECENTLY_RANKED, fn () => ['Alpha', 'Gamma', 'Beta']],
        'most divisive' => [ArtistDirectorySort::MOST_DIVISIVE, fn () => ['Alpha', 'Gamma', 'Beta']],
        'a to z' => [ArtistDirectorySort::A_TO_Z, fn () => ['Alpha', 'Beta', 'Gamma']],
    ]);

    it('falls back to most ranked for a sort that is not a chip', function () {
        Livewire::withQueryParams(['sort' => ArtistDirectorySort::THIS_MONTH->value])
            ->test(AllArtists::class)
            ->assertSet('sort', ArtistDirectorySort::MOST_RANKED);
    });

    it('reads the search from the address', function () {
        $match = ArtistPage::factory()->published()->for(Artist::factory()->state(['artist_name' => 'Phoebe Bridgers']))->createOne();
        $miss = ArtistPage::factory()->published()->for(Artist::factory()->state(['artist_name' => 'Mitski']))->createOne();

        $pages = Livewire::withQueryParams(['q' => 'phoebe'])
            ->test(AllArtists::class)
            ->assertSet('search', 'phoebe')
            ->instance()
            ->pages
            ->modelKeys();

        expect($pages)->toBe([$match->getKey()])->not->toContain($miss->getKey());
    });

    it('still pages while searching', function () {
        collect(range(1, 13))->each(fn (int $number) => ArtistPage::factory()->published()->for(Artist::factory()->state(['artist_name' => "Band {$number}"]))->createOne());

        $component = Livewire::withQueryParams(['q' => 'band'])->test(AllArtists::class);

        expect($component->instance()->pages)->toHaveCount(12)
            ->and($component->instance()->hasMorePages)->toBeTrue();
    });

    it('loads more as you scroll, and stops at the end', function () {
        ArtistPage::factory()->published()->count(13)->create();

        $component = Livewire::test(AllArtists::class)->assertSeeHtml('wire:intersect="loadMore"');

        expect($component->instance()->pages)->toHaveCount(12);

        $component->call('loadMore')->assertDontSeeHtml('wire:intersect="loadMore"');

        expect($component->instance()->pages)->toHaveCount(13);
    });

    it('starts from the first page when the sort changes', function () {
        Livewire::test(AllArtists::class)
            ->call('loadMore')
            ->assertSet('perPage', 24)
            ->call('setSort', ArtistDirectorySort::A_TO_Z->value)
            ->assertSet('sort', ArtistDirectorySort::A_TO_Z)
            ->assertSet('perPage', 12);
    });

    it('counts published artists only', function () {
        ArtistPage::factory()->published()->count(2)->create();
        ArtistPage::factory()->createOne(['public_rankings_count' => ApplicationDashboard::minArtistPageRankings() - 1]);

        expect(Livewire::test(AllArtists::class)->instance()->total)->toBe(2);
    });
});
