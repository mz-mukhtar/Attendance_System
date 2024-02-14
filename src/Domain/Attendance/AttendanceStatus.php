<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

/**
 * Student attendance status.
 */
enum AttendanceStatus: string
{
    case PRESENT = 'PRESENT';
    case ABSENT = 'ABSENT';
    case LATE = 'LATE';
    case EXCUSED = 'EXCUSED';
}

