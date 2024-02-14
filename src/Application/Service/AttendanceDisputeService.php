<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Application\Exception\DisputeAlreadyResolvedException;
use App\Application\Exception\DisputeCannotBeCreatedException;
use App\Domain\Audit\AuditType;
use App\Domain\Dispute\Dispute;
use App\Domain\Dispute\DisputeRepositoryInterface;
use App\Domain\Dispute\DisputeStatus;
use DateTimeImmutable;

final class AttendanceDisputeService
{
    public function __construct(
        private readonly DisputeRepositoryInterface $disputeRepository,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function createDispute(
        int $teacherAttendanceId,
        int $raisedByTeacherId,
        string $reason,
        AuditContext $auditContext,
    ): Dispute {
        if (trim($reason) === '') {
            throw new DisputeCannotBeCreatedException('Reason cannot be empty.');
        }

        // Check if a dispute already exists for this teacher attendance record
        $existingDispute = $this->disputeRepository->findByTeacherAttendanceId($teacherAttendanceId);
        if ($existingDispute instanceof Dispute && $existingDispute->isOpen()) {
            throw new DisputeCannotBeCreatedException('An open dispute already exists for this attendance record.');
        }

        $dispute = new Dispute(
            id: 0, // Repository will assign a real ID
            teacherAttendanceId: $teacherAttendanceId,
            raisedByTeacherId: $raisedByTeacherId,
            reason: trim($reason),
            status: DisputeStatus::OPEN,
            createdAt: new DateTimeImmutable(),
        );

        $savedDispute = $this->disputeRepository->save($dispute);

        // Audit logging
        $this->auditLogger->log(
            context: $auditContext,
            action: 'CREATE_DISPUTE',
            entityType: 'DISPUTE',
            entityId: (string)$savedDispute->getId(),
            metadata: [
                'dispute_id' => $savedDispute->getId(),
                'teacher_attendance_id' => $teacherAttendanceId,
                'raised_by_teacher_id' => $raisedByTeacherId,
                'reason' => trim($reason),
            ],
            type: AuditType::USER_ACTION,
        );

        return $savedDispute;
    }

    public function resolveDispute(
        int $disputeId,
        int $resolvedByAdminId,
        string $resolution,
        AuditContext $auditContext,
    ): Dispute {
        if (trim($resolution) === '') {
            throw new \InvalidArgumentException('Resolution cannot be empty.');
        }

        $dispute = $this->disputeRepository->findById($disputeId);
        if (!$dispute instanceof Dispute) {
            throw new \RuntimeException('Dispute not found.');
        }

        if (!$dispute->isOpen()) {
            throw new DisputeAlreadyResolvedException();
        }

        $dispute->resolve($resolvedByAdminId, trim($resolution));

        $savedDispute = $this->disputeRepository->save($dispute);

        // Audit logging
        $this->auditLogger->log(
            context: $auditContext,
            action: 'RESOLVE_DISPUTE',
            entityType: 'DISPUTE',
            entityId: (string)$disputeId,
            metadata: [
                'dispute_id' => $disputeId,
                'resolved_by_admin_id' => $resolvedByAdminId,
                'resolution' => trim($resolution),
                'previous_status' => 'OPEN',
                'new_status' => 'RESOLVED',
            ],
            type: AuditType::USER_ACTION,
        );

        return $savedDispute;
    }
}

