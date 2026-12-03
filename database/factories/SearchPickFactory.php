<?php

namespace Database\Factories;

use App\Enums\CrateEntityType;
use App\Models\SearchedEntity;
use App\Models\SearchPick;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SearchPick>
 */
class SearchPickFactory extends Factory
{
    public function definition(): array
    {
        return [
            'searched_entity_id' => SearchedEntity::factory(),
            'domain' => CrateEntityType::RANKING,
        ];
    }

    public function forDomain(CrateEntityType $domain): static
    {
        return $this->state(['domain' => $domain]);
    }
}
