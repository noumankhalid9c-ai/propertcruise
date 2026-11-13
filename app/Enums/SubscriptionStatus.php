<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case TRIAL = 'trial';
    case ACTIVE = 'active';
    case PAST_DUE = 'past_due';
    case SUSPENDED = 'suspended';
    case CANCELLED = 'cancelled';

    public function canAccessWorkspace(): bool
    {
        return in_array($this, [self::TRIAL, self::ACTIVE, self::PAST_DUE]);
    }
}

