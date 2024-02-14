<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

/**
 * Exception thrown when a JWT token has expired.
 */
final class TokenExpiredException extends RuntimeException
{
    public function __construct(string $message = 'Token has expired. Please log in again.')
    {
        parent::__construct($message);
    }
}

