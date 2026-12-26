<?php

namespace App\Enums\Blog;

enum BlogPostType: string
{
    case RELEASE = 'release';
    case ARTICLE = 'article';

    public function label(): string
    {
        return match ($this) {
            self::RELEASE => 'Release',
            self::ARTICLE => 'Article',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::RELEASE => 'Releases',
            self::ARTICLE => 'Articles',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::RELEASE => 'rocket-launch',
            self::ARTICLE => 'pen-tool',
        };
    }

    public function filamentColor(): string
    {
        return match ($this) {
            self::RELEASE => 'primary',
            self::ARTICLE => 'info',
        };
    }
}
