<?php

use App\Livewire\Artists\Spotlight;
use App\Models\ApplicationDashboard;
use App\Models\ArtistPage;
use App\Models\ArtistTrackScore;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\travelTo;

describe('who is in the spotlight', function () {
    it('picks the artist ranked most this month', function () {
        ArtistPage::factory()->published()->rankedThisMonth(2)->createOne();
        $expected = ArtistPage::factory()->published()->rankedThisMonth(5)->createOne();

        expect(Livewire::test(Spotlight::class)->instance()->page->is($expected))->toBeTrue();
    });

    it('never picks an unpublished artist', function () {
        $published = ArtistPage::factory()->published()->rankedThisMonth(2)->createOne();
        ArtistPage::factory()->rankedThisMonth(50)->createOne(['public_rankings_count' => ApplicationDashboard::minArtistPageRankings() - 1]);

        expect(Livewire::test(Spotlight::class)->instance()->page->is($published))->toBeTrue();
    });

    it('falls back to the most ranked artist when nobody ranked this month', function () {
        ArtistPage::factory()->published()->createOne();
        $expected = ArtistPage::factory()->createOne(['public_rankings_count' => ApplicationDashboard::minArtistPageRankings() + 5]);

        expect(Livewire::test(Spotlight::class)->instance()->page->is($expected))->toBeTrue();
    });

    it('shows nothing when no page is published', function () {
        ArtistPage::factory()->rankedThisMonth(5)->createOne(['public_rankings_count' => ApplicationDashboard::minArtistPageRankings() - 1]);

        expect(Livewire::test(Spotlight::class)->instance()->page)->toBeNull();
    });

    it('lists the configured number of top tracks in order', function () {
        config()->set('artist-pages.directory.spotlight_tracks', 3);
        $page = ArtistPage::factory()->published()->rankedThisMonth(1)->createOne();
        collect(range(5, 1))->each(fn (int $position) => ArtistTrackScore::factory()->createOne(['artist_page_id' => $page->getKey(), 'position' => $position]));

        expect(Livewire::test(Spotlight::class)->instance()->topTracks->pluck('position')->all())->toBe([1, 2, 3]);
    });
});

describe('the count it leads with', function () {
    it('counts only this month\'s rankings for a monthly pick', function () {
        $page = ArtistPage::factory()->published()->rankedThisMonth(3)->createOne(['public_rankings_count' => 40]);

        Livewire::test(Spotlight::class)
            ->assertSeeHtml('data-spotlight-count="'.$page->rankings_this_month.'"')
            ->assertDontSeeHtml('data-spotlight-count="'.$page->public_rankings_count.'"');
    });

    it('counts every ranking in a quiet month', function () {
        $page = ArtistPage::factory()->published()->createOne(['public_rankings_count' => 40]);

        Livewire::test(Spotlight::class)->assertSeeHtml('data-spotlight-count="'.$page->public_rankings_count.'"');
    });
});

describe('hiding it', function () {
    it('hides it for a signed-in user for the rest of the month', function () {
        ArtistPage::factory()->published()->createOne();
        $user = User::factory()->createOne();

        Livewire::actingAs($user)
            ->test(Spotlight::class)
            ->assertSet('hidden', false)
            ->call('hide')
            ->assertSet('hidden', true)
            ->assertSeeHtml('wire:click="show"');

        expect($user->fresh()->hidesArtistsSpotlight())->toBeTrue();

        Livewire::actingAs($user->fresh())->test(Spotlight::class)->assertSet('hidden', true);
    });

    it('shows it again when a new month starts', function () {
        ArtistPage::factory()->published()->createOne();
        $user = User::factory()->createOne();
        Livewire::actingAs($user)->test(Spotlight::class)->call('hide');

        travelTo(now()->addMonthNoOverflow()->startOfMonth());

        Livewire::actingAs($user->fresh())->test(Spotlight::class)->assertSet('hidden', false);
    });

    it('can be brought back', function () {
        ArtistPage::factory()->published()->createOne();
        $user = User::factory()->createOne();

        Livewire::actingAs($user)
            ->test(Spotlight::class)
            ->call('hide')
            ->call('show')
            ->assertSet('hidden', false);

        expect($user->fresh()->hidesArtistsSpotlight())->toBeFalse();
    });

    it('saves nothing for a guest', function () {
        ArtistPage::factory()->published()->createOne();

        Livewire::test(Spotlight::class)
            ->assertSeeHtml('x-on:click="open = false"')
            ->call('hide')
            ->assertForbidden();
    });
});
