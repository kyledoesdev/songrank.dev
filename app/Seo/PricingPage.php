<?php

namespace App\Seo;

use App\Enums\Billing\Plan;
use Laravel\Head\Facades\Head;

final class PricingPage
{
    public function handle(): void
    {
        $name = config('app.name');
        $price = Plan::PRO->price();
        $description = "{$name} is free to use with limits on rankings, tier lists, reviews and crates. {$name} Pro is a one-time {$price} purchase that lifts them. No subscription.";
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
