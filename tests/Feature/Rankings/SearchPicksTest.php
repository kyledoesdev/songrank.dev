<?php

use App\Enums\CrateEntityType;
use App\Livewire\SongRank\Setup\ArtistSetup;
use App\Livewire\SongRank\Setup\PlaylistSetup;
use App\Livewire\SongRank\Setup\ShowSetup;
use App\Models\ApplicationDashboard;
use App\Models\SearchedEntity;
use App\Models\SearchPick;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

describe('picking an artist', function () {
    it('counts the pick along with how big the catalog is', function () {
        fakeArtistAlbums([spotifyAlbumWithTracks('currents-id', 'album', [['let-it-happen-id', 'Let It Happen'], ['eventually-id', 'Eventually']])], releases: 37);

        pickArtistForRanking('tame-impala-id', 'Tame Impala');

        $pick = SearchPick::query()->with('entity')->sole();

        expect($pick->domain)->toBe(CrateEntityType::RANKING)
            ->and($pick->entity->entity_type)->toBe('artist')
            ->and($pick->entity->spotify_id)->toBe('tame-impala-id')
            ->and($pick->entity->release_count)->toBe(37);
    });

    it('still counts an artist refused for having too many releases', function () {
        ApplicationDashboard::query()->firstOrFail()->update(['max_artist_releases' => 10]);
        fakeArtistAlbums([], releases: 4000);

        $component = pickArtistForRanking('monstercat-id', 'Monstercat');

        $component->assertSet('selectedArtist', null);

        expect(SearchedEntity::query()->sole())
            ->spotify_id->toBe('monstercat-id')
            ->release_count->toBe(4000)
            ->and(SearchPick::query()->count())->toBe(1);
    });

    it('shares one entity across picks and keeps its name and cover current', function () {
        fakeArtistAlbums([spotifyAlbumWithTracks('currents-id', 'album', [['let-it-happen-id', 'Let It Happen'], ['eventually-id', 'Eventually']])]);

        pickArtistForRanking('tame-impala-id', 'Tame Impala', 'https://example.test/old.png');
        pickArtistForRanking('tame-impala-id', 'Tame Impala', 'https://example.test/new.png');

        expect(SearchedEntity::query()->sole()->cover())->toBe('https://example.test/new.png')
            ->and(SearchPick::query()->count())->toBe(2);
    });
});

describe('picking a playlist or a show', function () {
    it('counts a playlist once it is found', function () {
        fakePlaylist([spotifyTrack(), spotifyTrack(['id' => 'eventually-id', 'name' => 'Eventually'])]);

        Livewire::actingAs(User::factory()->createOne())
            ->test(PlaylistSetup::class)
            ->set('searchTerm', 'https://open.spotify.com/playlist/psych-rock-id')
            ->call('search')
            ->assertSet('selectedPlaylist.id', 'psych-rock-id');

        expect(SearchPick::query()->with('entity')->sole())
            ->domain->toBe(CrateEntityType::RANKING)
            ->entity->entity_type->toBe('playlist')
            ->entity->spotify_id->toBe('psych-rock-id');
    });

    it('counts a show once it is found', function () {
        fakeShow([['episode-one-id', 'Episode One'], ['episode-two-id', 'Episode Two']]);

        Livewire::actingAs(User::factory()->createOne())
            ->test(ShowSetup::class)
            ->set('searchTerm', 'https://open.spotify.com/show/song-exploder-id')
            ->call('search')
            ->assertSet('selectedShow.id', 'song-exploder-id');

        expect(SearchPick::query()->with('entity')->sole())
            ->entity->entity_type->toBe('show')
            ->entity->spotify_id->toBe('song-exploder-id');
    });

    it('counts nothing for a link that leads nowhere', function () {
        fakePlaylist([spotifyTrack()]);

        Livewire::actingAs(User::factory()->createOne())
            ->test(PlaylistSetup::class)
            ->set('searchTerm', 'https://example.test/not-a-playlist')
            ->call('search');

        expect(SearchPick::query()->exists())->toBeFalse();
    });

    it('counts nothing for a playlist spotify will not serve', function (int $status) {
        Http::fake([
            'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
            'https://api.spotify.com/v1/playlists/*' => Http::response(['error' => ['status' => $status]], $status),
        ]);

        $setup = Livewire::actingAs(User::factory()->createOne())
            ->test(PlaylistSetup::class)
            ->set('searchTerm', 'https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M')
            ->call('search')
            ->assertSet('selectedPlaylist', []);

        expect(alertsFrom($setup)->sole())->icon->toBe('error');
        expect(SearchPick::query()->exists())->toBeFalse()
            ->and(SearchedEntity::query()->exists())->toBeFalse();
    })->with([403, 404, 429]);

    it('counts nothing for a show spotify will not serve', function () {
        Http::fake([
            'https://accounts.spotify.com/*' => Http::response(['access_token' => 'fresh-token']),
            'https://api.spotify.com/v1/shows/*' => Http::response(['error' => ['status' => 404]], 404),
        ]);

        Livewire::actingAs(User::factory()->createOne())
            ->test(ShowSetup::class)
            ->set('searchTerm', 'https://open.spotify.com/show/song-exploder-id')
            ->call('search')
            ->assertSet('selectedShow', []);

        expect(SearchPick::query()->exists())->toBeFalse()
            ->and(SearchedEntity::query()->exists())->toBeFalse();
    });
});

function pickArtistForRanking(string $id, string $name, string $cover = 'https://example.test/artist.png'): Testable
{
    return Livewire::actingAs(User::factory()->createOne())
        ->test(ArtistSetup::class)
        ->set('searchedArtists', collect([['id' => $id, 'name' => $name, 'cover' => $cover]]))
        ->call('loadArtistSongs', $id);
}
