<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

/**
 * Computed punctuality status for teacher attendance.
 */
enum TeacherAttendanceStatus: string
{
    case ON_TIME = 'ON_TIME';
    case LATE = 'LATE';
    case ABSENT = 'ABSENT';
}


