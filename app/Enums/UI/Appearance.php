<?php

namespace App\Enums\UI;

enum Appearance: string
{
    case LIGHT = 'light';
    case DARK = 'dark';

    public function label(): string
    {
        return match ($this) {
            self::LIGHT => 'Light',
            self::DARK => 'Dark',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::LIGHT => 'sun',
            self::DARK => 'moon',
        };
    }
}
