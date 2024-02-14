<?php

declare(strict_types=1);

namespace App\Domain\Policy;

use DateTimeImmutable;

/**
 * Repository interface for attendance policy management.
 */
interface PolicyRepositoryInterface
{
    /**
     * Save an attendance policy.
     */
    public function save(AttendancePolicy $policy): AttendancePolicy;

    /**
     * Find the active policy for a school as of a specific date.
     *
     * This method implements policy versioning by finding the most recent policy
     * where effectiveFrom is on or before the asOfDate.
     *
     * @param int                $schoolId  School ID
     * @param DateTimeImmutable $asOfDate  The date to check policy effectiveness (typically the attendance date)
     *
     * @return AttendancePolicy|null The active policy, or null if no policy exists
     */
    public function findActivePolicyForSchool(int $schoolId, DateTimeImmutable $asOfDate): ?AttendancePolicy;
}

