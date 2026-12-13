<?php

namespace App\Seo;

use Laravel\Head\Facades\Head;

final class PricingPage
{
    public function handle(): void
    {
        $description = 'SongRank is free to use. Song Rank Pro is a one-time purchase that lifts every limit, with no subscription.';
        $url = route('pricing');

        Head::description($description);
        Head::canonical($url);

        Head::og(
            title: 'Pricing',
            description: $description,
            url: $url,
        );

        Head::twitter(
            title: 'Pricing',
            description: $description,
        );
    }
}
