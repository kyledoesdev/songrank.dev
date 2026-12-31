<?php

namespace App\Actions\Analytics;

use App\Contracts\AnalyticsProvider;
use App\Models\User;
use Illuminate\Support\Facades\Http;

final class SendAnalyticsEvent
{
    /**
     * A failed send is swallowed: analytics must never break the request that
     * triggered it.
     *
     * @param  array<string, mixed>  $properties
     */
    public function handle(User $user, string $event, array $properties = []): void
    {
        $provider = app(AnalyticsProvider::class);

        if (! $provider->isEnabled()) {
            return;
        }

        rescue(fn () => Http::timeout(3)->post(
            $provider->captureUrl(),
            $provider->payload($user, $event, $properties),
        ), report: false);
    }
}
