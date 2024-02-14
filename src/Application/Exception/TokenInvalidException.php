<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

/**
 * Exception thrown when a JWT token is invalid (malformed, wrong algorithm, or invalid signature).
 */
final class TokenInvalidException extends RuntimeException
{
    public function __construct(string $message = 'Invalid token. Please log in again.')
    {
        parent::__construct($message);
    }
}

