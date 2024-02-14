<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Domain\Audit\AuditLog;
use App\Domain\Audit\AuditRepositoryInterface;
use App\Domain\Audit\AuditType;

/**
 * Central service for recording audit events.
 *
 * All write operations should be logged through this service to ensure
 * tamper-resistant, append-only audit trails.
 */
final class AuditLogger
{
    public function __construct(
        private readonly AuditRepositoryInterface $auditRepository,
    ) {
    }

    /**
     * Log an audit event.
     *
     * @param AuditContext         $context    Request context (actor, role, correlation ID, etc.)
     * @param string               $action     Action identifier (e.g., 'USER_LOGIN', 'ATTENDANCE_CREATED')
     * @param string               $entityType Entity type (e.g., 'USER', 'TEACHER_ATTENDANCE')
     * @param string|null          $entityId   Target entity ID (can be null for non-entity actions)
     * @param array<string, mixed> $metadata   Structured metadata (will be JSON-encoded)
     * @param AuditType            $type       Event type (USER_ACTION or SYSTEM_EVENT)
     */
    public function log(
        AuditContext $context,
        string $action,
        string $entityType,
        ?string $entityId,
        array $metadata,
        AuditType $type,
    ): void {
        $log = AuditLog::create(
            context: $context,
            action: $action,
            entityType: $entityType,
            entityId: $entityId,
            metadata: $metadata,
            previousHash: null, // TODO: Fetch last log hash for chain integrity
            type: $type,
        );

        $this->auditRepository->save($log);
    }
}

