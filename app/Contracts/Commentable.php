<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

interface Commentable
{
    public function user(): BelongsTo;

    public function comments(): MorphMany;

    public function commentableName(): string;

    public function commentUrl(): string;
}
