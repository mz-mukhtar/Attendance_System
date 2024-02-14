<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use DateTimeImmutable;

/**
 * Attendance session representing a specific instance of a schedule (e.g., "Math on 2023-10-27").
 */
final readonly class AttendanceSession
{
    public function __construct(
        public ?int $id,
        public int $scheduleId,
        public DateTimeImmutable $date,
        public AttendanceSessionStatus $status,
        public DateTimeImmutable $createdAt,
    ) {
    }

    public function isOpen(): bool
    {
        return $this->status === AttendanceSessionStatus::Open;
    }
}


