<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Attendance\EvaluationResult;
use App\Domain\Attendance\TeacherAttendanceStatus;
use App\Domain\Policy\AttendancePolicy;
use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Pure service for evaluating teacher punctuality based on schedule,
 * raw arrival event, and a specific attendance policy.
 */
final class TeacherAttendanceEvaluator
{
    /**
     * Evaluate punctuality.
     *
     * @param DateTimeImmutable      $scheduleStartTime  Planned class start time.
     * @param DateTimeImmutable|null $arrivalTimestamp   Server timestamp when rep clicked ARRIVED; null for ABSENT.
     * @param string                 $repInput           Raw input from class representative: "ARRIVED" or "ABSENT".
     * @param AttendancePolicy       $policy             Policy snapshot providing lateness threshold.
     */
    public function evaluate(
        DateTimeImmutable $scheduleStartTime,
        ?DateTimeImmutable $arrivalTimestamp,
        string $repInput,
        AttendancePolicy $policy,
    ): EvaluationResult {
        $normalizedInput = strtoupper(trim($repInput));

        if ($normalizedInput === 'ABSENT') {
            // For ABSENT, we treat status as ABSENT regardless of arrivalTimestamp.
            return new EvaluationResult(
                status: TeacherAttendanceStatus::ABSENT,
                policyId: $policy->getId(),
                lateThresholdMinutes: $policy->getLateThresholdMinutes(),
                scheduleStartTime: $scheduleStartTime,
                arrivalTimestamp: null,
            );
        }

        if ($normalizedInput !== 'ARRIVED') {
            throw new InvalidArgumentException('repInput must be either "ARRIVED" or "ABSENT".');
        }

        if ($arrivalTimestamp === null) {
            throw new InvalidArgumentException('arrivalTimestamp cannot be null when repInput is "ARRIVED".');
        }

        $thresholdMinutes = $policy->getLateThresholdMinutes();
        $cutoff = $scheduleStartTime->add(new DateInterval('PT' . $thresholdMinutes . 'M'));

        $status = $arrivalTimestamp <= $cutoff
            ? TeacherAttendanceStatus::ON_TIME
            : TeacherAttendanceStatus::LATE;

        return new EvaluationResult(
            status: $status,
            policyId: $policy->getId(),
            lateThresholdMinutes: $thresholdMinutes,
            scheduleStartTime: $scheduleStartTime,
            arrivalTimestamp: $arrivalTimestamp,
        );
    }
}


