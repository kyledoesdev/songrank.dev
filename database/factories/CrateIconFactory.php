<?php

namespace Database\Factories;

use App\Models\CrateIcon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CrateIcon>
 */
class CrateIconFactory extends Factory
{
    public function definition(): array
    {
        /* Heroicons the seeder leaves alone, because the icon column is unique. */
        $icon = fake()->unique()->randomElement([
            'academic-cap', 'beaker', 'bell', 'bolt', 'book-open', 'briefcase', 'cake', 'camera', 'cloud', 'cube',
            'flag', 'gift', 'key', 'map', 'megaphone', 'moon', 'puzzle-piece', 'radio', 'rocket-launch', 'sun', 'tag', 'ticket',
        ]);

        return [
            'name' => Str::headline($icon),
            'icon' => $icon,
            'is_pro' => false,
            'is_active' => true,
        ];
    }

    public function pro(): static
    {
        return $this->state(['is_pro' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
