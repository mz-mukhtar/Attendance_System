<?php

declare(strict_types=1);

namespace App\Domain\Policy;

use DateTimeImmutable;

/**
 * Attendance policy defining lateness thresholds for a school.
 *
 * Policies are versioned by effectiveFrom date to ensure past records
 * are not affected by policy changes.
 */
final readonly class AttendancePolicy
{
    public function __construct(
        public ?int $id,
        public int $schoolId,
        public int $lateThresholdMinutes,
        public DateTimeImmutable $effectiveFrom,
        public int $createdByAdminId,
        public DateTimeImmutable $createdAt,
    ) {
        if ($this->lateThresholdMinutes < 0) {
            throw new \InvalidArgumentException('lateThresholdMinutes must be non-negative.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLateThresholdMinutes(): int
    {
        return $this->lateThresholdMinutes;
    }
}
