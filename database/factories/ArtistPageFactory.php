<?php

namespace Database\Factories;

use App\Models\Artist;
use App\Models\ArtistPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtistPage>
 */
class ArtistPageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'artist_id' => Artist::factory(),
            'public_rankings_count' => 0,
            'public_tierlists_count' => 0,
            'public_reviews_count' => 0,
            'insights' => [],
            'built_at' => now(),
        ];
    }

    public function stale(): static
    {
        return $this->state(['stale_at' => now()]);
    }
}
