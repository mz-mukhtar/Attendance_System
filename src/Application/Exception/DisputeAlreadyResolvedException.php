<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

final class DisputeAlreadyResolvedException extends RuntimeException
{
    public function __construct(string $message = 'Dispute has already been resolved.')
    {
        parent::__construct($message);
    }
}

