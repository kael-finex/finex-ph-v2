<?php

namespace App\Enums;

enum AccountStatus: string
{
    case PendingActivation = 'pending_activation';
    case Active = 'active';
    case Suspended = 'suspended';
    case Disabled = 'disabled';
    case Locked = 'locked';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::PendingActivation => in_array($target, [self::Active, self::Disabled], true),
            self::Active => in_array($target, [self::Suspended, self::Disabled, self::Locked], true),
            self::Suspended => in_array($target, [self::Active, self::Disabled], true),
            self::Locked => in_array($target, [self::Active, self::Suspended, self::Disabled], true),
            self::Disabled => in_array($target, [self::Active], true),
        };
    }

    public function isOperational(): bool
    {
        return $this === self::Active;
    }
}
