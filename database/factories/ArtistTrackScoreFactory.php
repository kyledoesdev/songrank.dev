<?php

namespace Database\Factories;

use App\Models\ArtistPage;
use App\Models\ArtistTrackScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtistTrackScore>
 */
class ArtistTrackScoreFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'artist_page_id' => ArtistPage::factory(),
            'track_key' => sha1($title),
            'title' => $title,
            'spotify_song_id' => str()->random(16),
            'cover' => 'https://example.test/tracks/'.str()->random(16).'.png',
            'position' => 1,
            'score' => 0.5,
            'mean_percentile' => 0.5,
            'spread' => 0.2,
            'appearances' => 3,
            'top_ten_count' => 0,
            'top_ten_eligible' => 0,
            'bottom_ten_count' => 0,
            'first_count' => 0,
        ];
    }
}
