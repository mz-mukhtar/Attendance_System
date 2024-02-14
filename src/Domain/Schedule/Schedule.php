<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

use DateTimeImmutable;

/**
 * Schedule entity representing a recurring class session.
 */
final readonly class Schedule
{
    public function __construct(
        public ?int $id,
        public int $classId,
        public int $teacherId,
        public string $subjectName,
        /**
         * ISO-8601 numeric representation of the day of the week (1 = Monday, 7 = Sunday).
         */
        public int $dayOfWeek,
        /**
         * Start time in "HH:MM" format (24-hour).
         */
        public string $startTime,
        /**
         * End time in "HH:MM" format (24-hour).
         */
        public string $endTime,
        public DateTimeImmutable $createdAt,
        public ?string $roomNumber = null,
    ) {
    }
}
