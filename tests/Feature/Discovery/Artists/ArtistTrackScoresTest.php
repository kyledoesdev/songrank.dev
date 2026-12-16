<?php

use App\Enums\RankingType;
use App\Models\Artist;
use App\Models\ArtistTrackScore;
use App\Models\Playlist;
use App\Models\Ranking;
use App\Models\Song;

beforeEach(function () {
    config()->set('artist-pages.min_appearances', 1);
    config()->set('artist-pages.min_appearance_share', 0);
    config()->set('artist-pages.shrinkage_weight', 2);
    config()->set('artist-pages.top_ten_min_songs', 20);
});

describe('scoring', function () {
    it('places each song by its share of the list, whatever the list length', function () {
        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ['Opener', 'Middle', 'Closer']);
        publicArtistRanking($artist, ['Opener', 'Middle', 'Third', 'Fourth', 'Closer']);

        $page = rebuiltArtistPage($artist);
        $middle = scoreFor($page->trackScores, 'Middle');

        expect($page->trackScores->first()->title)->toBe('Opener')
            ->and($page->trackScores->last()->title)->toBe('Closer')
            ->and($middle->mean_percentile)->toBe(round((1 / 2 + 3 / 4) / 2, 4))
            ->and($middle->score)->toBe(shrunkScore([1 / 2, 3 / 4]));
    });

    it('pulls a song few people ranked toward the middle', function () {
        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ['One Off', ...fillerSongTitles(8)]);

        collect(range(1, 4))->each(fn () => publicArtistRanking($artist, ['Filler 1', 'Steady', ...fillerSongTitles(7, 'Other')]));

        $titles = artistPageTitles($artist);

        expect($titles->search('Steady'))->toBeLessThan($titles->search('One Off'));
    });

    it('scores the versions of one song together, under the id most rankings used', function () {
        $artist = Artist::factory()->createOne();

        $single = publicArtistRanking($artist, ['Drop Dead', 'B Side']);
        $album = publicArtistRanking($artist, ['drop  dead', 'B Side']);
        publicArtistRanking($artist, ['DROP DEAD', 'B Side']);

        $albumSong = $album->songs->first();
        Song::query()->whereIn('ranking_id', [$single->getKey(), $album->getKey()])->where('rank', 1)
            ->update(['spotify_song_id' => $albumSong->spotify_song_id]);

        $scores = rebuiltArtistPage($artist)->trackScores;

        expect($scores)->toHaveCount(2)
            ->and($scores->first()->appearances)->toBe(3)
            ->and($scores->first()->spotify_song_id)->toBe($albumSong->spotify_song_id);
    });

    it('treats curly, straight and garbled apostrophes as one song, shown with a straight one', function () {
        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ["Don\u{2019}t Stop", 'B Side']);
        publicArtistRanking($artist, ["Don\u{00E2}\u{20AC}\u{2122}t Stop", 'B Side']);
        publicArtistRanking($artist, ["Don't Stop", 'B Side']);

        $scores = rebuiltArtistPage($artist)->trackScores;

        expect($scores->first()->appearances)->toBe(3)
            ->and($scores->first()->title)->toBe("Don't Stop");
    });

    it('keeps a song titled 0 and leaves out songs with no title', function () {
        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ['0', '', 'Last']);

        expect(artistPageTitles($artist)->all())->toBe(['0', 'Last']);
    });

    it('leaves out songs too few rankings include', function () {
        config()->set('artist-pages.min_appearance_share', 0.5);

        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ['Everywhere', 'Twice', 'Once']);
        publicArtistRanking($artist, ['Everywhere', 'Twice']);
        publicArtistRanking($artist, ['Everywhere', 'Common']);
        publicArtistRanking($artist, ['Everywhere', 'Common']);

        expect(artistPageTitles($artist)->all())->toEqualCanonicalizing(['Everywhere', 'Twice', 'Common']);
    });

    it('counts the top and bottom ten only in rankings long enough for them to mean something', function () {
        $longEnough = config('artist-pages.top_ten_min_songs');
        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ['Hit', ...fillerSongTitles($longEnough - 2), 'Miss']);
        publicArtistRanking($artist, ['Hit', 'Miss']);

        $scores = rebuiltArtistPage($artist)->trackScores;
        $hit = scoreFor($scores, 'Hit');
        $miss = scoreFor($scores, 'Miss');

        expect($hit->first_count)->toBe(2)
            ->and($hit->top_ten_count)->toBe(1)
            ->and($hit->top_ten_eligible)->toBe(1)
            ->and($miss->bottom_ten_count)->toBe(1)
            ->and($miss->top_ten_count)->toBe(0);
    });

    it('picks the ranking closest to the community order as the typical one', function () {
        $artist = Artist::factory()->createOne();
        $order = ['First', 'Second', 'Third', 'Fourth'];

        $inOrder = publicArtistRanking($artist, $order);
        $alsoInOrder = publicArtistRanking($artist, $order);
        $reversed = publicArtistRanking($artist, array_reverse($order));

        expect(rebuiltArtistPage($artist)->typical_ranking_id)
            ->toBeIn([$inOrder->getKey(), $alsoInOrder->getKey()])
            ->not->toBe($reversed->getKey());
    });
});

describe('which rankings count', function () {
    it('only counts public, finished rankings of the artist', function () {
        $artist = Artist::factory()->createOne();

        $counted = publicArtistRanking($artist, ['Counted', 'Also Counted']);
        publicArtistRanking($artist, ['Private', 'Song'], ['is_public' => false]);
        publicArtistRanking($artist, ['Unfinished', 'Song'], ['is_ranked' => false]);
        publicArtistRanking($artist, ['Deleted', 'Song'])->delete();
        Ranking::factory()->playlist(Playlist::factory()->createOne())->create([
            'is_public' => true,
            'is_ranked' => true,
        ])->songs()->update(['artist_id' => $artist->getKey()]);

        $page = rebuiltArtistPage($artist);

        expect($page->public_rankings_count)->toBe(1)
            ->and($page->trackScores->pluck('title')->all())->toEqualCanonicalizing($counted->songs->pluck('title')->all());
    });

    it('leaves out songs the artist only features on', function () {
        $artist = Artist::factory()->createOne();

        $ranking = publicArtistRanking($artist, ['Their Own', 'Guest Spot', 'Also Theirs']);
        $ranking->songs->firstWhere('title', 'Guest Spot')->forceFill(['featured_artist' => true])->save();

        expect(artistPageTitles($artist)->all())->toBe(['Their Own', 'Also Theirs']);
    });

    it('counts rankings of the artist only', function () {
        $artist = Artist::factory()->createOne();

        publicArtistRanking($artist, ['Mine', 'Also Mine']);
        publicArtistRanking(Artist::factory()->createOne(), ['Theirs', 'Also Theirs']);

        expect(rebuiltArtistPage($artist)->public_rankings_count)->toBe(1)
            ->and(Ranking::query()->where('type', RankingType::ARTIST->value)->public()->completed()->count())->toBe(2);
    });
});

function scoreFor(iterable $scores, string $title): ArtistTrackScore
{
    return collect($scores)->firstWhere('title', $title);
}

/**
 * The score the page should give a song placed at these percentiles.
 *
 * @param  list<float>  $percentiles
 */
function shrunkScore(array $percentiles): float
{
    $weight = config('artist-pages.shrinkage_weight');

    return round((array_sum($percentiles) + $weight * 0.5) / (count($percentiles) + $weight), 4);
}
