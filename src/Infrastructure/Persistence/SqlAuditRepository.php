<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Audit\AuditContext;
use App\Domain\Audit\AuditLog;
use App\Domain\Audit\AuditRepositoryInterface;
use App\Domain\Audit\AuditType;
use DateTimeImmutable;
use PDO;

final class SqlAuditRepository implements AuditRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    public function save(AuditLog $log): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, metadata, previous_hash, hash, type, created_at)
             VALUES (:actor_id, :action, :entity_type, :entity_id, :metadata, :previous_hash, :hash, :type, :created_at)'
        );

        $hash = $log->computeHash();

        $stmt->execute([
            'actor_id' => $log->context->actorUserId,
            'action' => $log->action,
            'entity_type' => $log->entityType,
            'entity_id' => $log->entityId,
            'metadata' => json_encode($log->metadata),
            'previous_hash' => $log->previousHash,
            'hash' => $hash,
            'type' => $log->type->value,
            'created_at' => $log->createdAt->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<AuditLog>
     */
    public function searchLogs(array $filters): array
    {
        $sql = 'SELECT * FROM audit_logs WHERE 1=1';
        $params = [];

        if (isset($filters['actorId'])) {
            $sql .= ' AND actor_id = :actor_id';
            $params['actor_id'] = $filters['actorId'];
        }

        if (isset($filters['entityType'])) {
            $sql .= ' AND entity_type = :entity_type';
            $params['entity_type'] = $filters['entityType'];
        }

        if (isset($filters['action'])) {
            $sql .= ' AND action = :action';
            $params['action'] = $filters['action'];
        }

        $sql .= ' ORDER BY id ASC';

        $limit = (int) ($filters['limit'] ?? 100);
        $offset = (int) ($filters['offset'] ?? 0);
        $sql .= " LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): AuditLog
    {
        return new AuditLog(
            id: (int) $row['id'],
            context: new AuditContext(
                actorUserId: $row['actor_id'] !== null ? (int) $row['actor_id'] : null,
                roleId: null,
                correlationId: '',
                ipAddress: null,
                userAgent: null,
                timestamp: new DateTimeImmutable($row['created_at']),
            ),
            action: (string) $row['action'],
            entityType: (string) $row['entity_type'],
            entityId: $row['entity_id'],
            metadata: json_decode((string) $row['metadata'], true) ?? [],
            previousHash: $row['previous_hash'],
            hash: $row['hash'],
            type: AuditType::from((string) $row['type']),
            createdAt: new DateTimeImmutable($row['created_at']),
        );
    }
}
