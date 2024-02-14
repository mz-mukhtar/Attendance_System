<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Policy\AttendancePolicy;
use App\Domain\Policy\PolicyRepositoryInterface;
use DateTimeImmutable;
use PDO;

class SqlPolicyRepository implements PolicyRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function save(AttendancePolicy $policy): AttendancePolicy
    {
        // TODO: Implement persistence when table is ready
        return $policy;
    }

    public function findActivePolicyForSchool(int $schoolId, DateTimeImmutable $asOfDate): ?AttendancePolicy
    {
        // Return a default policy for now
        // 15 minutes late threshold
        return new AttendancePolicy(
            id: 1,
            schoolId: $schoolId,
            lateThresholdMinutes: 15,
            effectiveFrom: new DateTimeImmutable('2024-01-01'),
            createdByAdminId: 1,
            createdAt: new DateTimeImmutable('2024-01-01')
        );
    }
}
