<?php

namespace App\Enums;

enum WebhookDeliveryOutcome: string
{
    case PENDING = 'pending';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
    case BLOCKED = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::SUCCEEDED => 'Succeeded',
            self::FAILED => 'Failed',
            self::BLOCKED => 'Blocked',
        };
    }

    public static function labelFor(?string $outcome): ?string
    {
        if ($outcome === null) {
            return null;
        }

        return self::tryFrom($outcome)?->label() ?? $outcome;
    }
}
