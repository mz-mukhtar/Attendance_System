<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Academic\AcademicRepositoryInterface;
use App\Domain\Attendance\AttendanceRepositoryInterface;
use App\Domain\Schedule\ScheduleRepositoryInterface;

/**
 * Central service for data integrity checks and deletion rules.
 *
 * This service acts as a single point of truth for "can this be deleted?" questions.
 * It enforces soft-delete rules to prevent irreversible actions that would break
 * historical data integrity.
 */
final class DataIntegrityGuard
{
    public function __construct(
        private readonly AcademicRepositoryInterface $academicRepository,
        private readonly AttendanceRepositoryInterface $attendanceRepository,
        private readonly ScheduleRepositoryInterface $scheduleRepository,
    ) {
    }

    /**
     * Check if a school can be deleted.
     *
     * **Rule:** A school cannot be deleted if it has Classes.
     *
     * **Rationale:** Deleting a school with active classes would orphan academic records
     * and break referential integrity. Classes must be deleted or reassigned first.
     *
     * @param int $schoolId School ID to check
     *
     * @return bool True if school can be deleted, false if it has dependencies
     */
    public function canDeleteSchool(int $schoolId): bool
    {
        // Deletion prevented: School has active classes.
        return !$this->academicRepository->hasClasses($schoolId);
    }

    /**
     * Check if a class can be deleted.
     *
     * **Rule:** A class cannot be deleted if it has Schedules or Students assigned.
     *
     * **Rationale:** Deleting a class with schedules or student enrollments would:
     * - Break schedule-to-class relationships
     * - Orphan student attendance records
     * - Destroy historical attendance data integrity
     *
     * This method delegates to the repository's existing `canDeleteClass` logic,
     * which checks for students, schedules, and attendance sessions.
     *
     * @param int $classId Class ID to check
     *
     * @return bool True if class can be deleted, false if it has dependencies
     */
    public function canDeleteClass(int $classId): bool
    {
        // Deletion prevented: Class has students, schedules, or attendance records.
        return $this->academicRepository->canDeleteClass($classId);
    }

    /**
     * Check if a schedule can be deleted.
     *
     * **Rule:** A schedule cannot be deleted if it has AttendanceSessions linked to it.
     *
     * **Rationale:** Deleting a schedule with attendance sessions would:
     * - Break the link between attendance records and their source schedule
     * - Make it impossible to trace attendance back to the original timetable
     * - Destroy audit trail integrity for historical attendance data
     *
     * Schedules are the blueprint for attendance sessions. Once attendance has been
     * recorded for a schedule, the schedule becomes part of the historical record
     * and must be preserved for data integrity and compliance purposes.
     *
     * @param int $scheduleId Schedule ID to check
     *
     * @return bool True if schedule can be deleted, false if it has attendance sessions
     */
    public function canDeleteSchedule(int $scheduleId): bool
    {
        // Deletion prevented: Schedule has attendance sessions linked to it.
        return !$this->scheduleRepository->hasAttendanceSessions($scheduleId);
    }
}

