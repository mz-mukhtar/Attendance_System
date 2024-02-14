<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

enum AttendanceSessionStatus: string
{
    case Open = 'open';
    case Locked = 'locked';
}


