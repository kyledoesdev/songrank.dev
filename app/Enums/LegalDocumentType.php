<?php

namespace App\Enums;

enum LegalDocumentType: string
{
    case TERMS = 'terms';
    case PRIVACY = 'privacy';

    public function label(): string
    {
        return match ($this) {
            self::TERMS => 'Terms of Service',
            self::PRIVACY => 'Privacy Policy',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TERMS => 'The rules for using SongRank: signing in with Spotify, what you can post, how the one-time Pro purchase works, and when accounts or Pro can be closed.',
            self::PRIVACY => 'What SongRank collects when you sign in with Spotify, how it is used and shared, the analytics that run on the site, and how to export or delete your data.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::TERMS => 'fa-file-contract',
            self::PRIVACY => 'fa-shield-halved',
        };
    }

    public function filamentColor(): string
    {
        return match ($this) {
            self::TERMS => 'warning',
            self::PRIVACY => 'info',
        };
    }
}
