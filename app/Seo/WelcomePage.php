<?php

namespace App\Seo;

use Laravel\Head\Facades\Head;

final class WelcomePage
{
    public function handle(): void
    {
        Head::title('Rank songs, make tier lists and review music');

        Head::schema([
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => config('app.name'),
            'url' => config('app.url'),
            'description' => Organization::description(),
            'applicationCategory' => 'EntertainmentApplication',
            'operatingSystem' => 'All',
            'browserRequirements' => 'Requires a modern web browser',
            'offers' => [
                [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                    'description' => 'Free tier with rankings, tier lists, reviews, and catalog',
                ],
                [
                    '@type' => 'Offer',
                    'price' => '10.00',
                    'priceCurrency' => 'USD',
                    'description' => config('app.name').' Pro: a one-time purchase for unlimited lists and more',
                ],
            ],
            'author' => [
                '@type' => 'Person',
                'name' => 'Kyle',
                'url' => 'https://kyledoes.dev',
            ],
        ]);
    }
}
