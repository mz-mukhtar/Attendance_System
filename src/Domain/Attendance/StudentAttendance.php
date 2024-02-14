<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use DateTimeImmutable;

/**
 * Student attendance record for a specific session.
 */
final readonly class StudentAttendance
{
    public function __construct(
        public ?int $id,
        public int $sessionId,
        public int $studentId,
        public AttendanceStatus $status,
        public DateTimeImmutable $markedAt,
    ) {
    }
}

