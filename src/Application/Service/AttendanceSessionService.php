<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Application\Exception\AttendanceWindowClosedException;
use App\Application\Exception\SessionLockedException;
use App\Domain\Attendance\AttendanceSession;
use App\Domain\Attendance\AttendanceSessionRepositoryInterface;
use App\Domain\Attendance\AttendanceSessionStatus;
use App\Domain\Audit\AuditType;
use App\Domain\Schedule\Schedule;
use App\Domain\Schedule\ScheduleRepositoryInterface;
use DateInterval;
use DateTimeImmutable;
use RuntimeException;

final class AttendanceSessionService
{
    public function __construct(
        private readonly AttendanceSessionRepositoryInterface $sessionRepository,
        private readonly ScheduleRepositoryInterface $scheduleRepository,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function createOrGetSession(
        int $scheduleId,
        DateTimeImmutable $date,
        AuditContext $auditContext,
    ): AttendanceSession {
        $schedule = $this->scheduleRepository->findById($scheduleId);
        if (!$schedule instanceof Schedule) {
            throw new RuntimeException('Schedule not found.');
        }

        // Ensure date aligns with schedule day_of_week (1..7).
        if ((int)$date->format('N') !== $schedule->dayOfWeek) {
            throw new RuntimeException('Date does not match schedule day of week.');
        }

        $existing = $this->sessionRepository->findByScheduleAndDate($scheduleId, $date);
        if ($existing instanceof AttendanceSession) {
            return $existing;
        }

        $session = new AttendanceSession(
            id: 0, // to be replaced by repository on save
            scheduleId: $scheduleId,
            date: $date,
            status: AttendanceSessionStatus::Open,
            createdAt: new DateTimeImmutable(),
        );

        $savedSession = $this->sessionRepository->save($session);

        // Audit logging (only log when session is actually created, not retrieved)
        $this->auditLogger->log(
            context: $auditContext,
            action: 'CREATE_ATTENDANCE_SESSION',
            entityType: 'ATTENDANCE_SESSION',
            entityId: (string)($savedSession->id ?? 0),
            metadata: [
                'session_id' => $savedSession->id,
                'schedule_id' => $scheduleId,
                'date' => $date->format('Y-m-d'),
                'day_of_week' => (int)$date->format('N'),
            ],
            type: AuditType::USER_ACTION,
        );

        return $savedSession;
    }

    /**
     * Record a teacher arrival event for a given session, enforcing:
     * - Session must be open.
     * - Current server time must be within the allowed window:
     *   15 minutes before schedule start to 30 minutes after schedule end.
     *
     * This method only enforces boundaries; actual persistence of the teacher
     * arrival record is handled elsewhere.
     */
    public function recordTeacherArrival(
        int $sessionId,
        AuditContext $auditContext,
    ): void {
        $session = $this->sessionRepository->findById($sessionId);
        if (!$session instanceof AttendanceSession) {
            throw new RuntimeException('Attendance session not found.');
        }

        if (!$session->isOpen()) {
            throw new SessionLockedException();
        }

        $schedule = $this->scheduleRepository->findById($session->scheduleId);
        if (!$schedule instanceof Schedule) {
            throw new RuntimeException('Schedule not found for attendance session.');
        }

        $now = new DateTimeImmutable();

        // Parse time strings to DateTimeImmutable for window calculation
        $startTime = DateTimeImmutable::createFromFormat('H:i', $schedule->startTime);
        $endTime = DateTimeImmutable::createFromFormat('H:i', $schedule->endTime);
        
        if ($startTime === false || $endTime === false) {
            throw new RuntimeException('Invalid schedule time format.');
        }

        // Combine with session date for accurate window calculation
        $sessionDate = $session->date->format('Y-m-d');
        $startDateTime = DateTimeImmutable::createFromFormat('Y-m-d H:i', $sessionDate . ' ' . $schedule->startTime);
        $endDateTime = DateTimeImmutable::createFromFormat('Y-m-d H:i', $sessionDate . ' ' . $schedule->endTime);
        
        if ($startDateTime === false || $endDateTime === false) {
            throw new RuntimeException('Failed to parse schedule times.');
        }

        $startWindow = $startDateTime->sub(new DateInterval('PT15M'));
        $endWindow = $endDateTime->add(new DateInterval('PT30M'));

        if ($now < $startWindow || $now > $endWindow) {
            throw new AttendanceWindowClosedException();
        }

        // Audit logging: Record that teacher arrival was validated (boundary check passed)
        // Note: Actual teacher attendance persistence is handled elsewhere, but we log
        // the boundary validation event for forensic purposes.
        $this->auditLogger->log(
            context: $auditContext,
            action: 'TEACHER_ARRIVAL_VALIDATED',
            entityType: 'ATTENDANCE_SESSION',
            entityId: (string)$sessionId,
            metadata: [
                'session_id' => $sessionId,
                'schedule_id' => $session->scheduleId,
                'date' => $session->date->format('Y-m-d'),
                'validation_time' => $now->format('c'),
                'window_start' => $startWindow->format('c'),
                'window_end' => $endWindow->format('c'),
            ],
            type: AuditType::USER_ACTION,
        );

        // At this layer we only enforce session/window boundaries.
        // Actual teacher attendance persistence will be implemented
        // in a dedicated service using this boundary check.
    }
}


