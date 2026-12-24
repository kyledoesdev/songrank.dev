<?php

namespace App\Enums\Billing;

enum ProLicenseStatus: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case ABANDONED = 'abandoned';
    case REFUNDED = 'refunded';
    case REVOKED = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Awaiting Payment',
            self::ACTIVE => 'Active',
            self::ABANDONED => 'Abandoned',
            self::REFUNDED => 'Refunded',
            self::REVOKED => 'Revoked',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::PENDING => 'hourglass',
            self::ACTIVE => 'check-circle',
            self::ABANDONED => 'ghost',
            self::REFUNDED => 'rotate-ccw',
            self::REVOKED => 'no-symbol',
        };
    }

    public function filamentColor(): string
    {
        return match ($this) {
            self::PENDING => 'warning',
            self::ACTIVE => 'success',
            self::ABANDONED => 'gray',
            self::REFUNDED => 'info',
            self::REVOKED => 'danger',
        };
    }

    public function grantsAccess(): bool
    {
        return $this === self::ACTIVE;
    }
}
