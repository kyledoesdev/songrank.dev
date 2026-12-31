<?php

namespace App\Contracts;

use App\Models\User;

interface AnalyticsProvider
{
    public function isEnabled(): bool;

    public function captureUrl(): string;

    public function payload(User $user, string $event, array $properties = []): array;
}
