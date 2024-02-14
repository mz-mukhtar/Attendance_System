<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

final class AttendanceWindowClosedException extends RuntimeException
{
    public function __construct(string $message = 'Attendance window is closed.')
    {
        parent::__construct($message);
    }
}


