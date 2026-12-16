<?php

namespace App\Actions\Artists;

use App\Models\Artist;
use App\Models\ArtistPage;
use App\Models\ArtistTrackScore;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\Tierlist;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class RebuildArtistPage
{
    /**
     * Rebuilds the artist's page from their public records, or removes it once they have none.
     */
    public function handle(Artist $artist): ?ArtistPage
    {
        if ($artist->is_podcast) {
            $artist->page()->delete();

            return null;
        }

        $startedAt = now();

        $rankings = Ranking::query()->forArtistPage($artist)->get();
        $tierlistAuthors = Tierlist::query()->forArtistPage($artist)->pluck('user_id');
        $reviews = Review::query()->forArtistPage($artist)->get(['id', 'user_id', 'subject_type', 'stars']);

        if ($rankings->isEmpty() && $tierlistAuthors->isEmpty() && $reviews->isEmpty()) {
            $artist->page()->delete();

            return null;
        }

        $scores = (new BuildArtistTrackScores)->handle($rankings);
        $agreement = (new MeasureRankingAgreement)->handle($rankings, $scores);

        $page = DB::transaction(function () use ($artist, $rankings, $tierlistAuthors, $reviews, $scores, $agreement) {
            $page = ArtistPage::query()->updateOrCreate(['artist_id' => $artist->getKey()], [
                'public_rankings_count' => $rankings->count(),
                'public_tierlists_count' => $tierlistAuthors->count(),
                'public_reviews_count' => $reviews->count(),
                'contributors_count' => $rankings->pluck('user_id')->merge($tierlistAuthors)->merge($reviews->pluck('user_id'))->unique()->count(),
                'rankers_count' => $rankings->pluck('user_id')->unique()->count(),
                'average_review_stars' => $this->averageStars($artist, $reviews),
                'agreement' => $agreement['agreement'],
                ...(new CountArtistRankingsByMonth)->handle($rankings),
                'typical_ranking_id' => $agreement['typical_ranking_id'],
                'insights' => (new FindArtistInsights)->handle($scores, $rankings, $agreement['agreement']),
                'last_ranked_at' => $rankings->map(fn (Ranking $ranking) => $ranking->getRawOriginal('completed_at'))->max(),
                'built_at' => now(),
            ]);

            ArtistTrackScore::query()->where('artist_page_id', $page->getKey())->delete();

            $scores
                ->map(fn (array $score) => [
                    ...$score,
                    'artist_page_id' => $page->getKey(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
                ->chunk(500)
                ->each(fn (Collection $rows) => ArtistTrackScore::query()->insert($rows->values()->all()));

            return $page;
        });

        /* A page marked stale while it was being read keeps the flag, so the next run picks it up. */
        ArtistPage::query()
            ->whereKey($page->getKey())
            ->where('stale_at', '<', $startedAt)
            ->update(['stale_at' => null]);

        return $page->refresh();
    }

    /**
     * The mean score of scored reviews about the artist themself, not their albums or tracks.
     *
     * @param  Collection<int, Review>  $reviews
     */
    private function averageStars(Artist $artist, Collection $reviews): ?float
    {
        $average = $reviews
            ->where('subject_type', $artist->getMorphClass())
            ->whereNotNull('stars')
            ->avg('stars');

        return ! is_null($average) ? round($average, 1) : null;
    }
}
