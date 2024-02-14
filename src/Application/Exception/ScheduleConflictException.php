<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

final class ScheduleConflictException extends RuntimeException
{
    public function __construct(string $message = 'Schedule conflict: Teacher is already booked during this time slot.')
    {
        parent::__construct($message);
    }
}

