<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * User account status enum.
 *
 * Defines the possible states a user account can be in.
 */
enum UserStatus: string
{
    case ACTIVE = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case LOCKED = 'LOCKED';
    case SUSPENDED = 'SUSPENDED';

    /**
     * Check if the status allows authentication.
     */
    public function allowsAuthentication(): bool
    {
        return $this === self::ACTIVE;
    }
}

