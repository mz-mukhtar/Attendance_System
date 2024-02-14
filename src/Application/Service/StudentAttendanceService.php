<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Application\Exception\SessionLockedException;
use App\Application\Exception\UnauthorizedScopeException;
use App\Domain\Academic\AcademicClass;
use App\Domain\Academic\AcademicRepositoryInterface;
use App\Domain\Attendance\AttendanceRepositoryInterface;
use App\Domain\Attendance\AttendanceSession;
use App\Domain\Attendance\AttendanceSessionStatus;
use App\Domain\Attendance\AttendanceStatus;
use App\Domain\Attendance\StudentAttendance;
use App\Domain\Audit\AuditType;
use App\Domain\Schedule\Schedule;
use App\Domain\Schedule\ScheduleRepositoryInterface;
use App\Domain\User\User;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

/**
 * Service for recording student attendance.
 */
final class StudentAttendanceService
{
    public function __construct(
        private readonly AttendanceRepositoryInterface $attendanceRepository,
        private readonly ScheduleRepositoryInterface $scheduleRepository,
        private readonly AcademicRepositoryInterface $academicRepository,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    /**
     * Mark student attendance for a schedule session.
     *
     * @param User   $actor          The user marking attendance
     * @param int    $scheduleId     The schedule ID
     * @param string $date           Date in 'Y-m-d' format
     * @param array  $attendanceData Array of ['student_id' => int, 'status' => string]
     *
     * @throws InvalidArgumentException if validation fails
     * @throws UnauthorizedScopeException if actor lacks permission
     * @throws SessionLockedException if session is locked
     * @throws RuntimeException if schedule not found or date is invalid
     */
    public function markAttendance(
        User $actor,
        int $scheduleId,
        string $date,
        array $attendanceData,
        AuditContext $auditContext,
    ): void {
        // Validate schedule exists
        $schedule = $this->scheduleRepository->findById($scheduleId);
        if (!$schedule instanceof Schedule) {
            throw new RuntimeException('Schedule not found.');
        }

        // Scope/Role validation: Actor must be the Teacher assigned to the Schedule OR a School Admin
        $this->validateScope($actor, $schedule);

        // Parse and validate date
        $sessionDate = $this->parseDate($date);

        // Time check: Cannot mark attendance for future dates
        $today = new DateTimeImmutable('today');
        if ($sessionDate > $today) {
            throw new InvalidArgumentException('Cannot mark attendance for future dates.');
        }

        // Session Management: Check if AttendanceSession exists, create if not
        $session = $this->attendanceRepository->findSession($scheduleId, $sessionDate);
        if (!$session instanceof AttendanceSession) {
            $session = new AttendanceSession(
                id: null,
                scheduleId: $scheduleId,
                date: $sessionDate,
                status: AttendanceSessionStatus::Open,
                createdAt: new DateTimeImmutable(),
            );
            $session = $this->attendanceRepository->createSession($session);
        }

        // Lock check: If Session is LOCKED, throw exception
        if ($this->attendanceRepository->isSessionLocked($session->id ?? 0)) {
            throw new SessionLockedException('Attendance session is locked and cannot be modified.');
        }

        // Validate attendance data
        $this->validateAttendanceData($attendanceData);

        // Create StudentAttendance entities
        $attendances = [];
        $now = new DateTimeImmutable();
        foreach ($attendanceData as $data) {
            $status = $this->parseAttendanceStatus($data['status']);
            $attendances[] = new StudentAttendance(
                id: null,
                sessionId: $session->id ?? 0,
                studentId: (int)$data['student_id'],
                status: $status,
                markedAt: $now,
            );
        }

        // Persistence: Prefer bulk save for performance
        if (count($attendances) > 1) {
            $this->attendanceRepository->bulkSaveStudentAttendance($attendances);
        } else {
            foreach ($attendances as $attendance) {
                $this->attendanceRepository->saveStudentAttendance($attendance);
            }
        }

        // Audit logging (summary)
        $this->auditLogger->log(
            context: $auditContext,
            action: 'MARK_STUDENT_ATTENDANCE',
            entityType: 'ATTENDANCE_SESSION',
            entityId: (string)($session->id ?? 0),
            metadata: [
                'session_id' => $session->id,
                'schedule_id' => $scheduleId,
                'date' => $date,
                'student_count' => count($attendances),
                'status_breakdown' => $this->getStatusBreakdown($attendances),
            ],
            type: AuditType::USER_ACTION,
        );
    }

    /**
     * Validate that the actor has permission to mark attendance.
     *
     * Rule: Actor must be the Teacher assigned to the Schedule OR a School Admin.
     *
     * @throws UnauthorizedScopeException if scope validation fails
     */
    private function validateScope(User $actor, Schedule $schedule): void
    {
        $isSuperAdmin = $this->isSuperAdmin($actor->getRoleId());
        $isSchoolAdmin = $this->isSchoolAdmin($actor->getRoleId());
        $isTeacher = $this->isTeacher($actor->getRoleId());

        // Super Admin: Allow all
        if ($isSuperAdmin) {
            return;
        }

        // School Admin: Allow if they have access to the class's school
        if ($isSchoolAdmin) {
            $class = $this->academicRepository->findClassById($schedule->classId);
            if (!$class instanceof AcademicClass) {
                throw new RuntimeException('Class not found for scope validation.');
            }

            $actorSchoolId = $actor->getSchoolId();
            if ($actorSchoolId === null) {
                throw new UnauthorizedScopeException(
                    'School Admin must have an assigned school to mark attendance.'
                );
            }

            if ($class->schoolId !== $actorSchoolId) {
                throw new UnauthorizedScopeException(
                    "School Admin can only mark attendance for classes in their assigned school (ID: {$actorSchoolId})."
                );
            }

            return;
        }

        // Teacher: Allow only if they are assigned to this schedule
        if ($isTeacher) {
            if ($actor->getId() !== $schedule->teacherId) {
                throw new UnauthorizedScopeException(
                    'Only the assigned teacher can mark attendance for this schedule.'
                );
            }

            return;
        }

        // Others: Not authorized
        throw new UnauthorizedScopeException(
            'Only Super Admin, School Admin, or the assigned Teacher can mark attendance.'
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
        if ($parsed === false) {
            throw new InvalidArgumentException(
                "Invalid date format. Expected 'Y-m-d' (e.g., '2023-10-27'), got: '{$date}'."
            );
        }

        // Ensure we only have the date part (no time)
        return new DateTimeImmutable($parsed->format('Y-m-d'));
    }

    /**
     * Validate attendance data structure.
     *
     * @throws InvalidArgumentException if data is invalid
     */
    private function validateAttendanceData(array $attendanceData): void
    {
        if (empty($attendanceData)) {
            throw new InvalidArgumentException('Attendance data cannot be empty.');
        }

        foreach ($attendanceData as $index => $data) {
            if (!is_array($data)) {
                throw new InvalidArgumentException(
                    "Attendance data item at index {$index} must be an array."
                );
            }

            if (!isset($data['student_id']) || !is_numeric($data['student_id'])) {
                throw new InvalidArgumentException(
                    "Attendance data item at index {$index} must have a valid 'student_id'."
                );
            }

            if (!isset($data['status']) || !is_string($data['status'])) {
                throw new InvalidArgumentException(
                    "Attendance data item at index {$index} must have a 'status' string."
                );
            }

            // Validate status is a valid enum value
            try {
                $this->parseAttendanceStatus($data['status']);
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException(
                    "Attendance data item at index {$index}: {$e->getMessage()}"
                );
            }
        }
    }

    /**
     * Parse attendance status string to enum.
     *
     * @throws InvalidArgumentException if status is invalid
     */
    private function parseAttendanceStatus(string $status): AttendanceStatus
    {
        $normalized = strtoupper(trim($status));

        return match ($normalized) {
            'PRESENT' => AttendanceStatus::PRESENT,
            'ABSENT' => AttendanceStatus::ABSENT,
            'LATE' => AttendanceStatus::LATE,
            'EXCUSED' => AttendanceStatus::EXCUSED,
            default => throw new InvalidArgumentException(
                "Invalid attendance status: '{$status}'. Must be one of: PRESENT, ABSENT, LATE, EXCUSED."
            ),
        };
    }

    /**
     * Get status breakdown for audit logging.
     *
     * @param array<StudentAttendance> $attendances
     *
     * @return array<string, int>
     */
    private function getStatusBreakdown(array $attendances): array
    {
        $breakdown = [
            'PRESENT' => 0,
            'ABSENT' => 0,
            'LATE' => 0,
            'EXCUSED' => 0,
        ];

        foreach ($attendances as $attendance) {
            $breakdown[$attendance->status->value]++;
        }

        return $breakdown;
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

    /**
     * Check if a roleId corresponds to Teacher.
     *
     * TODO: Implement proper roleId to Role enum mapping.
     */
    private function isTeacher(int $roleId): bool
    {
        return $roleId === 4; // Placeholder - assumes Teacher has roleId = 4
    }
}

