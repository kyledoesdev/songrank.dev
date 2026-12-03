<?php

namespace Database\Factories;

use App\Models\SearchedEntity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SearchedEntity>
 */
class SearchedEntityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'entity_type' => 'artist',
            'spotify_id' => str()->random(22),
            'name' => fake()->name(),
            'cover' => 'https://example.test/searched/'.str()->random(16).'.png',
            'release_count' => null,
        ];
    }

    public function ofType(string $entityType): static
    {
        return $this->state(['entity_type' => $entityType]);
    }

    public function withReleases(int $count): static
    {
        return $this->state(['entity_type' => 'artist', 'release_count' => $count]);
    }
}
