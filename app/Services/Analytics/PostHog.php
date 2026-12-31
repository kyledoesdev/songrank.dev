<?php

namespace App\Services\Analytics;

use App\Contracts\AnalyticsProvider;
use App\Models\User;

final class PostHog implements AnalyticsProvider
{
    public function isEnabled(): bool
    {
        return config('analytics.enabled') && filled(config('analytics.key'));
    }

    public function captureUrl(): string
    {
        return config('analytics.host').'/i/v0/e/';
    }

    /**
     * Geolocation is off because the request comes from our server, not from
     * wherever the user is.
     */
    public function payload(User $user, string $event, array $properties = []): array
    {
        return [
            'api_key' => config('analytics.key'),
            'event' => $event,
            'distinct_id' => (string) $user->getKey(),
            'timestamp' => now()->toIso8601ZuluString(),
            'properties' => [
                ...$properties,
                '$set' => [...$properties['$set'] ?? [], 'name' => $user->name],
                '$geoip_disable' => true,
            ],
        ];
    }
}
