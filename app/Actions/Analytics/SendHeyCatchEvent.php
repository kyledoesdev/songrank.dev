<?php

namespace App\Actions\Analytics;

use App\Models\ApplicationDashboard;
use App\Models\User;
use Illuminate\Support\Facades\Http;

final class SendHeyCatchEvent
{
    /**
     * Report a business event to HeyCatch for one user, unless it is switched
     * off in the admin dashboard. A failed send is swallowed: analytics must
     * never break the request that triggered it.
     *
     * @param  array<string, mixed>  $properties
     */
    public function handle(User $user, string $event, array $properties = []): void
    {
        if (! config('heycatch.enabled')
            || ! ApplicationDashboard::heycatchEnabled()
            || blank(config('heycatch.project_key'))
            || blank(config('heycatch.ingest_key'))) {
            return;
        }

        rescue(fn () => Http::timeout(3)->post(config('heycatch.capture_url'), [
            'api_key' => config('heycatch.ingest_key'),
            'event' => $event,
            'distinct_id' => (string) $user->getKey(),
            'timestamp' => now()->toIso8601ZuluString(),
            'properties' => [
                ...$properties,
                'heycatch_project_key' => config('heycatch.project_key'),
                '$groups' => ['project' => config('heycatch.project_key')],
                '$lib' => 'heycatch-python',
                'heycatch_custom_user_event' => true,
            ],
        ]), report: false);
    }
}
