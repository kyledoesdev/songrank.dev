<?php

use App\Enums\Artists\ArtistsTab;
use App\Livewire\Artists\Directory;
use Livewire\Livewire;

use function Pest\Laravel\get;

describe('the artists tabs', function () {
    it('opens on Discover', function () {
        Livewire::test(Directory::class)
            ->assertSet('tab', ArtistsTab::DISCOVER)
            ->assertSeeLivewire(ArtistsTab::DISCOVER->component());
    });

    it('opens the tab named in the address and only that one', function (ArtistsTab $tab) {
        $other = collect(ArtistsTab::cases())->first(fn (ArtistsTab $case) => $case !== $tab);

        Livewire::withQueryParams(['tab' => $tab->value])
            ->test(Directory::class)
            ->assertSet('tab', $tab)
            ->assertSeeLivewire($tab->component())
            ->assertDontSeeLivewire($other->component());
    })->with(ArtistsTab::cases());

    it('falls back to Discover for an unknown tab', function () {
        Livewire::withQueryParams(['tab' => 'nonsense'])
            ->test(Directory::class)
            ->assertSet('tab', ArtistsTab::DISCOVER);
    });

    it('links each tab by its address', function (ArtistsTab $tab) {
        Livewire::test(Directory::class)
            ->assertSeeHtml('href="'.route('artists', ['tab' => $tab->value]).'"');
    })->with(ArtistsTab::cases());
});

describe('the nav', function () {
    it('links to the artists page and marks it current there', function () {
        $current = '~href="'.preg_quote(route('artists'), '~').'"\s+aria-current="page"~';

        expect(get(route('artists'))->assertOk()->getContent())->toMatch($current);

        $explore = get(route('explore'))->assertOk()->getContent();

        expect($explore)->toContain('href="'.route('artists').'"')
            ->not->toMatch($current);
    });
});
