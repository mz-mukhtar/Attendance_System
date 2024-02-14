<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use DateTimeImmutable;

interface AuditRepositoryInterface
{
    /**
     * Save an audit log entry.
     *
     * This method is append-only. No update or delete operations are allowed.
     */
    public function save(AuditLog $log): void;

    /**
     * Search audit logs with filters.
     *
     * @param array<string, mixed> $filters Supported filters:
     *                                      - 'actorId' (int|null): Filter by actor user ID
     *                                      - 'entityType' (string|null): Filter by entity type
     *                                      - 'entityId' (string|null): Filter by entity ID
     *                                      - 'dateRange' (array{start: DateTimeImmutable, end: DateTimeImmutable}|null): Filter by date range
     *                                      - 'action' (string|null): Filter by action name
     *                                      - 'limit' (int): Maximum number of results (default: 100)
     *                                      - 'offset' (int): Pagination offset (default: 0)
     *
     * @return array<AuditLog> Array of audit log entries
     */
    public function searchLogs(array $filters): array;
}

