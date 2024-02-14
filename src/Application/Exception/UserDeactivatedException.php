<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

/**
 * Exception thrown when a user account is not active (INACTIVE, LOCKED, or SUSPENDED).
 */
final class UserDeactivatedException extends RuntimeException
{
    public function __construct(string $message = 'User account is not active. Please contact support.')
    {
        parent::__construct($message);
    }
}

