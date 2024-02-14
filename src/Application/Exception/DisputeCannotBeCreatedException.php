<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

final class DisputeCannotBeCreatedException extends RuntimeException
{
    public function __construct(string $message = 'Dispute cannot be created.')
    {
        parent::__construct($message);
    }
}

