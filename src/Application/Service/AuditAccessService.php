<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Application\Exception\UnauthorizedScopeException;
use App\Domain\Audit\AuditLog;
use App\Domain\Audit\AuditRepositoryInterface;
use App\Domain\Audit\AuditType;
use App\Domain\Auth\Role;
use App\Domain\Organization\OrganizationRepositoryInterface;
use App\Domain\User\User;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Service for accessing and reviewing audit logs.
 *
 * This service provides role-based access to audit logs while maintaining
 * the integrity of the audit trail through self-auditing.
 *
 * ## Tamper Detection Strategy
 *
 * To ensure the integrity of audit logs, the following strategies are recommended:
 *
 * 1. **Cryptographic Hash Chain:**
 *    - Each audit log entry includes a hash of the previous entry
 *    - The hash is computed as: `hash(previous_hash + current_entry_data)`
 *    - Any modification to a log entry breaks the chain
 *    - The `verifyIntegrity()` method checks the hash chain
 *
 * 2. **Read-Only Database User:**
 *    - Application uses a read-write database user for logging
 *    - Audit review uses a separate read-only database user
 *    - Prevents accidental or malicious modifications during review
 *
 * 3. **Immutable Storage:**
 *    - Audit logs are stored in append-only tables/collections
 *    - Database constraints prevent UPDATE/DELETE operations
 *    - Regular backups to immutable storage (e.g., WORM storage)
 *
 * 4. **Digital Signatures:**
 *    - Each log entry can be digitally signed with a private key
 *    - Verification uses the corresponding public key
 *    - Provides non-repudiation and tamper detection
 *
 * 5. **Regular Integrity Checks:**
 *    - Scheduled jobs run `verifyIntegrity()` periodically
 *    - Alerts are generated if tampering is detected
 *    - Results are logged to a separate secure audit system
 */
final class AuditAccessService
{
    public function __construct(
        private readonly AuditRepositoryInterface $auditRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    /**
     * Get audit logs with role-based scoping.
     *
     * Security & Scoping Rules:
     * - Super Admin: Can view ALL logs across the entire system
     * - College Admin: Can only view logs where entity_id or actor_id belongs to their College hierarchy
     * - School Admin: Can only view logs related to their specific School
     * - Teachers/Students: Denied access (403)
     *
     * Self-Auditing: Every log view is recorded with action 'AUDIT_LOG_VIEWED'.
     *
     * @param User              $actor   The user requesting the logs
     * @param array<string, mixed> $filters Search filters (actorId, entityType, entityId, dateRange, action)
     *
     * @return array<AuditLog> Filtered audit log entries
     *
     * @throws UnauthorizedScopeException if actor lacks permission
     * @throws InvalidArgumentException if filters are invalid
     */
    public function getLogs(User $actor, array $filters, AuditContext $auditContext): array
    {
        // Check access permission
        $this->validateAccess($actor);

        // Apply role-based scoping to filters
        $scopedFilters = $this->applyRoleScoping($actor, $filters);

        // Validate and normalize filters
        $normalizedFilters = $this->normalizeFilters($scopedFilters);

        // Retrieve logs
        $logs = $this->auditRepository->searchLogs($normalizedFilters);

        // Self-auditing: Log that audit logs were viewed
        $this->auditLogger->log(
            context: $auditContext,
            action: 'AUDIT_LOG_VIEWED',
            entityType: 'AUDIT_LOG',
            entityId: null,
            metadata: [
                'viewer_id' => $actor->getId(),
                'viewer_role_id' => $actor->getRoleId(),
                'filters_applied' => $normalizedFilters,
                'result_count' => count($logs),
            ],
            type: AuditType::USER_ACTION,
        );

        return $logs;
    }

    /**
     * Verify the integrity of audit logs.
     *
     * Iterates through the audit log chain and verifies:
     * 1. Hash Validity: Recomputes the hash of each entry and compares it with the stored hash.
     * 2. Chain Continuity: Verifies that the previous_hash of an entry matches the hash of the preceding entry.
     *
     * @return array<string, mixed> Integrity check results
     */
    public function verifyIntegrity(): array
    {
        $limit = 1000;
        $offset = 0;
        $errors = [];
        $checkedCount = 0;
        $previousLogHash = null;

        // Fetch logs in chronological order (ID ascending)
        // Note: Repository must support sorting by ID ASC for this to work
        while (true) {
            $logs = $this->auditRepository->searchLogs([
                'limit' => $limit,
                'offset' => $offset,
                // 'sort' => 'id_asc' // Assumed default or needs implementation
            ]);

            if (empty($logs)) {
                break;
            }

            foreach ($logs as $log) {
                $checkedCount++;

                // 1. Verify Hash Validity
                $computedHash = $log->computeHash();
                if ($computedHash !== $log->hash) {
                    $errors[] = [
                        'log_id' => $log->id,
                        'issue' => 'Hash Mismatch',
                        'stored_hash' => $log->hash,
                        'computed_hash' => $computedHash,
                    ];
                }

                // 2. Verify Chain Continuity (skip first log)
                if ($checkedCount > 1 && $log->previousHash !== $previousLogHash) {
                    $errors[] = [
                        'log_id' => $log->id,
                        'issue' => 'Broken Chain',
                        'expected_previous_hash' => $previousLogHash,
                        'actual_previous_hash' => $log->previousHash,
                    ];
                }

                $previousLogHash = $log->hash;
            }

            $offset += $limit;
        }

        if (count($errors) > 0) {
            return [
                'status' => 'compromised',
                'message' => 'Integrity verification failed. Tampering detected.',
                'error_count' => count($errors),
                'errors' => array_slice($errors, 0, 50), // Return first 50 errors
            ];
        }

        return [
            'status' => 'verified',
            'message' => 'Integrity check passed. No tampering detected.',
            'checked_count' => $checkedCount,
        ];
    }

    /**
     * Validate that the actor has permission to view audit logs.
     *
     * @throws UnauthorizedScopeException if access is denied
     */
    private function validateAccess(User $actor): void
    {
        $roleId = $actor->getRoleId();

        // Super Admin, College Admin, and School Admin can view logs
        // Teachers and Students are denied
        $allowedRoles = [
            Role::SuperAdmin,
            Role::CollegeAdmin,
            Role::SchoolAdmin,
        ];

        // TODO: Replace with proper roleId to Role enum mapping
        $isSuperAdmin = $roleId === 1;
        $isCollegeAdmin = $roleId === 2;
        $isSchoolAdmin = $roleId === 3;

        if (!$isSuperAdmin && !$isCollegeAdmin && !$isSchoolAdmin) {
            throw new UnauthorizedScopeException(
                'Only Super Admin, College Admin, and School Admin can view audit logs.'
            );
        }
    }

    /**
     * Apply role-based scoping to filters.
     *
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed> Filters with role-based constraints applied
     */
    private function applyRoleScoping(User $actor, array $filters): array
    {
        $roleId = $actor->getRoleId();

        // TODO: Replace with proper roleId to Role enum mapping
        $isSuperAdmin = $roleId === 1;
        $isCollegeAdmin = $roleId === 2;
        $isSchoolAdmin = $roleId === 3;

        // Super Admin: No scoping restrictions
        if ($isSuperAdmin) {
            return $filters;
        }

        // College Admin: Scope to their college hierarchy
        if ($isCollegeAdmin) {
            $collegeId = $actor->getCollegeId();
            if ($collegeId === null) {
                throw new UnauthorizedScopeException(
                    'College Admin must have an assigned college to view audit logs.'
                );
            }

            // Add college scope to filters
            // Note: This requires checking if entityId belongs to the college
            // For now, we'll rely on the repository implementation to handle this
            $filters['scope_college_id'] = $collegeId;

            return $filters;
        }

        // School Admin: Scope to their school
        if ($isSchoolAdmin) {
            $schoolId = $actor->getSchoolId();
            if ($schoolId === null) {
                throw new UnauthorizedScopeException(
                    'School Admin must have an assigned school to view audit logs.'
                );
            }

            // Add school scope to filters
            $filters['scope_school_id'] = $schoolId;

            return $filters;
        }

        return $filters;
    }

    /**
     * Normalize and validate filters.
     *
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed> Normalized filters
     *
     * @throws InvalidArgumentException if filters are invalid
     */
    private function normalizeFilters(array $filters): array
    {
        $normalized = [];

        // actorId: must be integer if provided
        if (isset($filters['actorId'])) {
            $actorId = $filters['actorId'];
            if (!is_int($actorId) && (!is_string($actorId) || !ctype_digit((string) $actorId))) {
                throw new InvalidArgumentException('actorId must be an integer.');
            }
            $normalized['actorId'] = (int) $actorId;
        }

        // entityType: must be string if provided
        if (isset($filters['entityType'])) {
            if (!is_string($filters['entityType'])) {
                throw new InvalidArgumentException('entityType must be a string.');
            }
            $normalized['entityType'] = trim($filters['entityType']);
        }

        // entityId: must be string if provided
        if (isset($filters['entityId'])) {
            if (!is_string($filters['entityId'])) {
                throw new InvalidArgumentException('entityId must be a string.');
            }
            $normalized['entityId'] = trim($filters['entityId']);
        }

        // action: must be string if provided
        if (isset($filters['action'])) {
            if (!is_string($filters['action'])) {
                throw new InvalidArgumentException('action must be a string.');
            }
            $normalized['action'] = trim($filters['action']);
        }

        // dateRange: must be array with start and end DateTimeImmutable
        if (isset($filters['dateRange'])) {
            if (!is_array($filters['dateRange'])) {
                throw new InvalidArgumentException('dateRange must be an array.');
            }

            $dateRange = $filters['dateRange'];
            if (!isset($dateRange['start']) || !isset($dateRange['end'])) {
                throw new InvalidArgumentException('dateRange must have "start" and "end" keys.');
            }

            $start = $dateRange['start'];
            $end = $dateRange['end'];

            if (!$start instanceof DateTimeImmutable) {
                throw new InvalidArgumentException('dateRange.start must be a DateTimeImmutable.');
            }
            if (!$end instanceof DateTimeImmutable) {
                throw new InvalidArgumentException('dateRange.end must be a DateTimeImmutable.');
            }

            if ($start > $end) {
                throw new InvalidArgumentException('dateRange.start must be before dateRange.end.');
            }

            $normalized['dateRange'] = [
                'start' => $start,
                'end' => $end,
            ];
        }

        // limit: default to 100, max 1000
        $normalized['limit'] = min(
            (int) ($filters['limit'] ?? 100),
            1000
        );

        // offset: default to 0
        $normalized['offset'] = max(
            (int) ($filters['offset'] ?? 0),
            0
        );

        // Scope filters (internal, set by applyRoleScoping)
        if (isset($filters['scope_college_id'])) {
            $normalized['scope_college_id'] = (int) $filters['scope_college_id'];
        }
        if (isset($filters['scope_school_id'])) {
            $normalized['scope_school_id'] = (int) $filters['scope_school_id'];
        }

        return $normalized;
    }
}

