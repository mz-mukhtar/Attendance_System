<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

final class EntityLockedException extends RuntimeException
{
    public function __construct(string $message = 'Entity is locked due to academic activity and cannot be modified.')
    {
        parent::__construct($message);
    }
}

