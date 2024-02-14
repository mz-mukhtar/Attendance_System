<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use DateTimeImmutable;

/**
 * Domain Entity representing a teacher's attendance record.
 * 
 * Records the raw arrival time and the system-computed status (ON_TIME/LATE/ABSENT).
 * Immutable once created.
 */
final readonly class TeacherAttendance
{
    public function __construct(
        public ?int $id,
        public int $sessionId,
        public int $teacherId,
        public int $markedByRepId,
        public ?DateTimeImmutable $arrivalTimestamp,
        public TeacherAttendanceStatus $systemStatus,
        public bool $isDisputed,
        public DateTimeImmutable $createdAt,
    ) {
    }
}
