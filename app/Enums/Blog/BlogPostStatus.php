<?php

namespace App\Enums\Blog;

use Carbon\CarbonInterface;

enum BlogPostStatus: string
{
    case DRAFT = 'draft';
    case SCHEDULED = 'scheduled';
    case LIVE = 'live';

    public static function fromPublishDate(?CarbonInterface $publishedAt): self
    {
        return match (true) {
            is_null($publishedAt) => self::DRAFT,
            $publishedAt->isFuture() => self::SCHEDULED,
            default => self::LIVE,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SCHEDULED => 'Scheduled',
            self::LIVE => 'Live',
        };
    }

    public function filamentColor(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::SCHEDULED => 'warning',
            self::LIVE => 'success',
        };
    }
}
