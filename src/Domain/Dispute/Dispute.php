<?php

declare(strict_types=1);

namespace App\Domain\Dispute;

use DateTimeImmutable;

final class Dispute
{
    public function __construct(
        private readonly int $id,
        private readonly int $teacherAttendanceId,
        private readonly int $raisedByTeacherId,
        private readonly string $reason,
        private DisputeStatus $status,
        private ?string $resolution = null,
        private ?int $resolvedByAdminId = null,
        private readonly DateTimeImmutable $createdAt = new DateTimeImmutable(),
        private ?DateTimeImmutable $resolvedAt = null,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTeacherAttendanceId(): int
    {
        return $this->teacherAttendanceId;
    }

    public function getRaisedByTeacherId(): int
    {
        return $this->raisedByTeacherId;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getStatus(): DisputeStatus
    {
        return $this->status;
    }

    public function getResolution(): ?string
    {
        return $this->resolution;
    }

    public function getResolvedByAdminId(): ?int
    {
        return $this->resolvedByAdminId;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getResolvedAt(): ?DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function isOpen(): bool
    {
        return $this->status === DisputeStatus::OPEN;
    }

    public function resolve(int $resolvedByAdminId, string $resolution): void
    {
        if (!$this->isOpen()) {
            throw new \RuntimeException('Cannot resolve a dispute that is not open.');
        }

        $this->status = DisputeStatus::RESOLVED;
        $this->resolution = $resolution;
        $this->resolvedByAdminId = $resolvedByAdminId;
        $this->resolvedAt = new DateTimeImmutable();
    }
}

