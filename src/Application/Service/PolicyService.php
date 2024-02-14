<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Application\Exception\UnauthorizedScopeException;
use App\Domain\Audit\AuditType;
use App\Domain\Organization\OrganizationRepositoryInterface;
use App\Domain\Organization\School;
use App\Domain\Policy\AttendancePolicy;
use App\Domain\Policy\PolicyRepositoryInterface;
use App\Domain\User\User;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

/**
 * Service for managing attendance policies (lateness thresholds).
 */
final class PolicyService
{
    public function __construct(
        private readonly PolicyRepositoryInterface $policyRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    /**
     * Set attendance policy for a school.
     *
     * @param User   $actor         The user setting the policy
     * @param int    $schoolId     School ID
     * @param int    $threshold    Late threshold in minutes (must be positive)
     * @param string $effectiveDate Effective date in 'Y-m-d' format (cannot be in the past)
     *
     * @throws InvalidArgumentException if validation fails
     * @throws UnauthorizedScopeException if actor lacks permission
     * @throws RuntimeException if school not found
     */
    public function setSchoolPolicy(
        User $actor,
        int $schoolId,
        int $threshold,
        string $effectiveDate,
        AuditContext $auditContext,
    ): AttendancePolicy {
        // Scope validation: Only School Admin (for their school) or Super Admin can set policies
        $this->validateScope($actor, $schoolId, 'Policy setting');

        // Validate threshold (must be positive integer)
        if ($threshold <= 0) {
            throw new InvalidArgumentException(
                "Late threshold must be a positive integer, got: {$threshold}."
            );
        }

        // Validate and parse effective date
        $effective = $this->parseDate($effectiveDate);

        // Policy changes are forward-looking only: effectiveDate cannot be in the past
        $today = new DateTimeImmutable('today');
        if ($effective < $today) {
            throw new InvalidArgumentException(
                "Effective date cannot be in the past. Policy changes are forward-looking only."
            );
        }

        // Verify school exists
        $school = $this->organizationRepository->findSchoolById($schoolId);
        if (!$school instanceof School) {
            throw new RuntimeException('School not found.');
        }

        // Create policy
        $policy = new AttendancePolicy(
            id: null, // Repository will assign a real ID
            schoolId: $schoolId,
            lateThresholdMinutes: $threshold,
            effectiveFrom: $effective,
            createdByAdminId: $actor->getId(),
            createdAt: new DateTimeImmutable(),
        );

        $savedPolicy = $this->policyRepository->save($policy);

        // Audit logging
        $this->auditLogger->log(
            context: $auditContext,
            action: 'SET_ATTENDANCE_POLICY',
            entityType: 'ATTENDANCE_POLICY',
            entityId: (string)$savedPolicy->id,
            metadata: [
                'policy_id' => $savedPolicy->id,
                'school_id' => $schoolId,
                'late_threshold_minutes' => $threshold,
                'effective_from' => $effectiveDate,
                'created_by_admin_id' => $actor->getId(),
            ],
            type: AuditType::USER_ACTION,
        );

        return $savedPolicy;
    }

    /**
     * Validate that the actor has permission to set policies for a school.
     *
     * Rules:
     * - Super Admin: Allow all
     * - School Admin: Allow only if schoolId matches actor's schoolId
     * - Others: Not authorized
     *
     * @throws UnauthorizedScopeException if scope validation fails
     */
    private function validateScope(User $actor, int $schoolId, string $operation): void
    {
        $isSuperAdmin = $this->isSuperAdmin($actor->getRoleId());
        $isSchoolAdmin = $this->isSchoolAdmin($actor->getRoleId());

        // Super Admin: Allow all
        if ($isSuperAdmin) {
            return;
        }

        // School Admin: Allow only if schoolId matches actor's schoolId
        if ($isSchoolAdmin) {
            $actorSchoolId = $actor->getSchoolId();
            if ($actorSchoolId === null) {
                throw new UnauthorizedScopeException(
                    "School Admin must have an assigned school to perform {$operation}."
                );
            }

            if ($schoolId !== $actorSchoolId) {
                throw new UnauthorizedScopeException(
                    "School Admin can only perform {$operation} for their assigned school (ID: {$actorSchoolId})."
                );
            }

            return;
        }

        // Others: Not authorized
        throw new UnauthorizedScopeException(
            "Only Super Admin or School Admin can perform {$operation}."
        );
    }

    /**
     * Parse and validate date string.
     *
     * @throws InvalidArgumentException if date format is invalid
     */
    private function parseDate(string $date): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException(
                "Invalid date format. Expected 'Y-m-d' (e.g., '2024-01-15'), got: '{$date}'."
            );
        }

        // Return date at start of day
        return new DateTimeImmutable($parsed->format('Y-m-d'));
    }

    /**
     * Check if a roleId corresponds to Super Admin.
     *
     * TODO: Implement proper roleId to Role enum mapping.
     */
    private function isSuperAdmin(int $roleId): bool
    {
        return $roleId === 1; // Placeholder
    }

    /**
     * Check if a roleId corresponds to School Admin.
     *
     * TODO: Implement proper roleId to Role enum mapping.
     */
    private function isSchoolAdmin(int $roleId): bool
    {
        return $roleId === 3; // Placeholder
    }
}

