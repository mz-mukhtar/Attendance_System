<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Application\Exception\ScheduleConflictException;
use App\Application\Exception\UnauthorizedScopeException;
use App\Domain\Academic\AcademicClass;
use App\Domain\Academic\AcademicRepositoryInterface;
use App\Domain\Audit\AuditType;
use App\Domain\Schedule\Schedule;
use App\Domain\Schedule\ScheduleRepositoryInterface;
use App\Domain\User\User;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

/**
 * Service for managing class schedules.
 */
final class ScheduleService
{
    public function __construct(
        private readonly ScheduleRepositoryInterface $scheduleRepository,
        private readonly AcademicRepositoryInterface $academicRepository,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    /**
     * Create a new schedule for a class.
     *
     * @param User   $actor      The user creating the schedule
     * @param int    $classId    The academic class ID
     * @param int    $teacherId  The teacher user ID
     * @param string $subject    Subject name
     * @param int    $day        Day of week (1=Monday to 7=Sunday)
     * @param string $start      Start time in "HH:MM" format
     * @param string $end        End time in "HH:MM" format
     *
     * @throws InvalidArgumentException if validation fails
     * @throws UnauthorizedScopeException if actor lacks permission
     * @throws ScheduleConflictException if teacher has a scheduling conflict
     * @throws RuntimeException if class not found
     */
    public function createSchedule(
        User $actor,
        int $classId,
        int $teacherId,
        string $subject,
        int $day,
        string $start,
        string $end,
        string $roomNumber,
        AuditContext $auditContext,
    ): Schedule {
        // Validate class exists
        $class = $this->academicRepository->findClassById($classId);
        if (!$class instanceof AcademicClass) {
            throw new RuntimeException('Class not found.');
        }

        // Scope validation: Actor must be School Admin for the school owning the class
        $this->validateScope($actor, $class->schoolId, 'Schedule creation');

        // Trim and validate inputs
        $subject = trim($subject);
        if ($subject === '') {
            throw new InvalidArgumentException('Subject name cannot be empty.');
        }

        // Validate day of week (1-7)
        if ($day < 1 || $day > 7) {
            throw new InvalidArgumentException('Day of week must be between 1 (Monday) and 7 (Sunday).');
        }

        // Validate time format and that start < end
        $this->validateTimeFormat($start, 'start');
        $this->validateTimeFormat($end, 'end');

        if (!$this->isTimeBefore($start, $end)) {
            throw new InvalidArgumentException('Start time must be before end time.');
        }

        // Check for scheduling conflicts
        if ($this->scheduleRepository->hasConflict($teacherId, $day, $start, $end)) {
            throw new ScheduleConflictException(
                "Teacher (ID: {$teacherId}) is already scheduled during {$start}-{$end} on day {$day}."
            );
        }

        $schedule = new Schedule(
            id: null, // Repository will assign a real ID
            classId: $classId,
            teacherId: $teacherId,
            subjectName: $subject,
            dayOfWeek: $day,
            startTime: $start,
            endTime: $end,
            createdAt: new DateTimeImmutable(),
            roomNumber: $roomNumber !== '' ? $roomNumber : null,
        );

        $savedSchedule = $this->scheduleRepository->save($schedule);

        // Audit logging
        $this->auditLogger->log(
            context: $auditContext,
            action: 'CREATE_SCHEDULE',
            entityType: 'SCHEDULE',
            entityId: (string) $savedSchedule->id,
            metadata: [
                'schedule_id' => $savedSchedule->id,
                'class_id' => $savedSchedule->classId,
                'teacher_id' => $savedSchedule->teacherId,
                'subject_name' => $savedSchedule->subjectName,
                'day_of_week' => $savedSchedule->dayOfWeek,
                'start_time' => $savedSchedule->startTime,
                'end_time' => $savedSchedule->endTime,
            ],
            type: AuditType::USER_ACTION,
        );

        return $savedSchedule;
    }

    /**
     * Validate that the actor has permission to create schedules for a school.
     *
     * Rule: Actor must be School Admin for the school owning the class.
     *
     * @throws UnauthorizedScopeException if scope validation fails
     */
    private function validateScope(User $actor, int $schoolId, string $operation): void
    {
        $isSuperAdmin = $this->isSuperAdmin($actor->getRoleId());
        $isSchoolAdmin = $this->isSchoolAdmin($actor->getRoleId());

        // Super Admin: Allow all
        if ($isSuperAdmin) {
            return;
        }

        // School Admin: Allow only if schoolId matches actor's schoolId
        if ($isSchoolAdmin) {
            $actorSchoolId = $actor->getSchoolId();
            if ($actorSchoolId === null) {
                throw new UnauthorizedScopeException(
                    "School Admin must have an assigned school to perform {$operation}."
                );
            }

            if ($schoolId !== $actorSchoolId) {
                throw new UnauthorizedScopeException(
                    "School Admin can only perform {$operation} for their assigned school (ID: {$actorSchoolId})."
                );
            }

            return;
        }

        // Others: Not authorized
        throw new UnauthorizedScopeException(
            "Only Super Admin or School Admin can perform {$operation}."
        );
    }

    /**
     * Validate time format is "HH:MM" (24-hour format).
     *
     * @throws InvalidArgumentException if format is invalid
     */
    private function validateTimeFormat(string $time, string $fieldName): void
    {
        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
            throw new InvalidArgumentException(
                "Invalid {$fieldName} time format. Expected 'HH:MM' (24-hour format), got: '{$time}'."
            );
        }
    }

    /**
     * Check if start time is before end time.
     *
     * @param string $start Start time in "HH:MM" format
     * @param string $end   End time in "HH:MM" format
     */
    private function isTimeBefore(string $start, string $end): bool
    {
        [$startHour, $startMinute] = explode(':', $start);
        [$endHour, $endMinute] = explode(':', $end);

        $startMinutes = (int) $startHour * 60 + (int) $startMinute;
        $endMinutes = (int) $endHour * 60 + (int) $endMinute;

        return $startMinutes < $endMinutes;
    }

    /**
     * Check if a roleId corresponds to Super Admin.
     *
     * TODO: Implement proper roleId to Role enum mapping.
     */
    private function isSuperAdmin(int $roleId): bool
    {
        return $roleId === 1; // Placeholder - assumes Super Admin has roleId = 1
    }

    /**
     * Check if a roleId corresponds to School Admin.
     *
     * TODO: Implement proper roleId to Role enum mapping.
     */
    private function isSchoolAdmin(int $roleId): bool
    {
        return $roleId === 3; // Placeholder - assumes School Admin has roleId = 3
    }

    /**
     * Search schedules (Public or Admin use).
     * 
     * @param array $criteria
     * @return array<Schedule>
     */
    public function searchSchedules(array $criteria): array
    {
        return $this->scheduleRepository->search($criteria);
    }
}

