<?php

namespace Database\Factories;

use App\Models\ApplicationDashboard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationDashboard>
 */
class ApplicationDashboardFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => config('app.name'),
            'about_page' => '<h2>Welcome to SongRank</h2><p>'.fake()->paragraph().'</p>',
            'support_page' => null,
            'version' => '2.0',
            'slideshow_speed' => 3,
            'max_artist_releases' => ApplicationDashboard::DEFAULT_MAX_ARTIST_RELEASES,
            'show_environment_badge' => true,
            'min_artist_page_rankings' => ApplicationDashboard::DEFAULT_MIN_ARTIST_PAGE_RANKINGS,
            'seo_terms' => 'song, ranking, spotify',
            'site_description' => fake()->realText(150),
            'organization_profiles' => ['https://github.com/'.fake()->userName()],
            'founder_profiles' => ['https://x.com/'.fake()->userName()],
        ];
    }
}
