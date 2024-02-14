<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use DateTimeImmutable;

/**
 * Immutable result of a teacher attendance evaluation.
 */
final readonly class EvaluationResult
{
    public function __construct(
        public TeacherAttendanceStatus $status,
        public int $policyId,
        public int $lateThresholdMinutes,
        public DateTimeImmutable $scheduleStartTime,
        public ?DateTimeImmutable $arrivalTimestamp,
    ) {
    }
}


