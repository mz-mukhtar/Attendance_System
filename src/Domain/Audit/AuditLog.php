<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use App\Application\Audit\AuditContext;
use DateTimeImmutable;

/**
 * Immutable audit log record representing a single audit event.
 */
final readonly class AuditLog
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public int $id,
        public AuditContext $context,
        public string $action,
        public string $entityType,
        public ?string $entityId,
        public array $metadata,
        public ?string $previousHash,
        public ?string $hash,
        public AuditType $type,
        public DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * Create a new AuditLog instance (typically used before persistence).
     *
     * @param array<string, mixed> $metadata
     */
    public static function create(
        AuditContext $context,
        string $action,
        string $entityType,
        ?string $entityId,
        array $metadata,
        ?string $previousHash,
        AuditType $type,
    ): self {
        $instance = new self(
            id: 0, // Repository will assign a real ID
            context: $context,
            action: $action,
            entityType: $entityType,
            entityId: $entityId,
            metadata: $metadata,
            previousHash: $previousHash,
            hash: null, // Computed before save
            type: $type,
            createdAt: new DateTimeImmutable(),
        );

        return $instance;
    }

    /**
     * Compute the hash for this log entry.
     */
    public function computeHash(): string
    {
        $data = [
            'previous_hash' => $this->previousHash,
            'actor_id' => $this->context->actorUserId,
            'action' => $this->action,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'metadata' => json_encode($this->metadata),
            'timestamp' => $this->createdAt->format('c'),
            'type' => $this->type->value,
        ];

        return hash('sha256', json_encode($data));
    }
}

