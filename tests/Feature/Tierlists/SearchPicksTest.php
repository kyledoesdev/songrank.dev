<?php

use App\Enums\CrateEntityType;
use App\Livewire\Tierlist\Setup\AlbumSetup;
use App\Livewire\Tierlist\Setup\ArtistSetup;
use App\Livewire\Tierlist\Setup\TrackSetup;
use App\Models\SearchPick;
use App\Models\User;
use Livewire\Livewire;

describe('putting a search result on the board', function () {
    it('counts each entry picked, under the list type', function () {
        fakeSearch('albums', [spotifyAlbum(), spotifyAlbum(['id' => 'slow-rush-id', 'name' => 'The Slow Rush'])]);

        Livewire::actingAs(User::factory()->createOne())
            ->test(AlbumSetup::class)
            ->set('searchTerm', 'tame impala')
            ->call('search')
            ->call('addEntry', 'currents-id')
            ->call('addEntry', 'slow-rush-id');

        $picks = SearchPick::query()->with('entity')->orderBy('id')->get();

        expect($picks->pluck('domain')->unique()->all())->toBe([CrateEntityType::TIERLIST])
            ->and($picks->pluck('entity.entity_type')->unique()->all())->toBe(['album'])
            ->and($picks->pluck('entity.spotify_id')->all())->toBe(['currents-id', 'slow-rush-id']);
    });

    it('does not count an entry that was already on the board', function () {
        fakeSearch('artists', [spotifyArtist()]);

        Livewire::actingAs(User::factory()->createOne())
            ->test(ArtistSetup::class)
            ->set('searchTerm', 'tame impala')
            ->call('search')
            ->call('addEntry', 'tame-impala-id')
            ->call('addEntry', 'tame-impala-id');

        expect(SearchPick::query()->count())->toBe(1);
    });

    it('does not count bringing back an entry that was taken off', function () {
        fakeSearch('artists', [spotifyArtist()]);

        Livewire::actingAs(User::factory()->createOne())
            ->test(ArtistSetup::class)
            ->set('searchTerm', 'tame impala')
            ->call('search')
            ->call('addEntry', 'tame-impala-id')
            ->call('removeEntries', ['tame-impala-id'])
            ->call('addEntry', 'tame-impala-id');

        expect(SearchPick::query()->count())->toBe(1);
    });
});

describe('seeding the board in bulk', function () {
    it('counts a discography as one pick of the artist, with its catalog size', function () {
        fakeArtistAlbums([spotifyAlbumWithTracks('currents-id', 'album', [['let-it-happen-id', 'Let It Happen'], ['eventually-id', 'Eventually']])], releases: 12);

        $component = Livewire::actingAs(User::factory()->createOne())
            ->test(TrackSetup::class)
            ->call('switchMode', 'artist')
            ->set('artistResults', [['id' => 'tame-impala-id', 'name' => 'Tame Impala', 'cover' => 'https://example.test/tame-impala.png']])
            ->call('loadDiscography', 'tame-impala-id');

        expect($component->get('bank'))->toHaveCount(2)
            ->and(SearchPick::query()->with('entity')->sole())
            ->domain->toBe(CrateEntityType::TIERLIST)
            ->entity->entity_type->toBe('artist')
            ->entity->release_count->toBe(12);
    });

    it('counts an imported playlist as one pick of the playlist', function () {
        fakePlaylist([spotifyTrack(), spotifyTrack(['id' => 'eventually-id', 'name' => 'Eventually'])]);

        $component = Livewire::actingAs(User::factory()->createOne())
            ->test(TrackSetup::class)
            ->call('switchMode', 'playlist')
            ->set('searchTerm', 'https://open.spotify.com/playlist/psych-rock-id')
            ->call('search');

        expect($component->get('bank'))->toHaveCount(2)
            ->and(SearchPick::query()->with('entity')->sole())
            ->entity->entity_type->toBe('playlist')
            ->entity->spotify_id->toBe('psych-rock-id');
    });
});
