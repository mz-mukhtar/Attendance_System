<?php

declare(strict_types=1);

namespace App\Application\Audit;

use DateTimeImmutable;

/**
 * Immutable context capturing the request state for audit logging.
 */
final readonly class AuditContext
{
    public function __construct(
        public ?int $actorUserId,
        public ?int $roleId,
        public string $correlationId,
        public ?string $ipAddress,
        public ?string $userAgent,
        public DateTimeImmutable $timestamp,
    ) {
    }
}

