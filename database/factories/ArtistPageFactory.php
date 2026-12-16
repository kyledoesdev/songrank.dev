<?php

namespace Database\Factories;

use App\Models\ApplicationDashboard;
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

    public function published(): static
    {
        return $this->state(fn () => ['public_rankings_count' => ApplicationDashboard::minArtistPageRankings()]);
    }

    public function rankedThisMonth(int $count): static
    {
        return $this->state(['rankings_this_month' => $count]);
    }

    public function withAgreement(float $agreement): static
    {
        return $this->state(['agreement' => $agreement]);
    }

    public function stale(): static
    {
        return $this->state(['stale_at' => now()]);
    }
}
