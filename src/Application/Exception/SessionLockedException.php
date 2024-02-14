<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

final class SessionLockedException extends RuntimeException
{
    public function __construct(string $message = 'Attendance session is locked.')
    {
        parent::__construct($message);
    }
}


