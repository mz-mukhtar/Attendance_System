<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

interface ScheduleRepositoryInterface
{
    /**
     * Save a schedule entity.
     */
    public function save(Schedule $schedule): Schedule;

    /**
     * Find a schedule by ID.
     */
    public function findById(int $id): ?Schedule;

    /**
     * Check if a teacher has a scheduling conflict.
     *
     * Conflict rule: Two time slots overlap if (StartA < EndB) AND (EndA > StartB).
     *
     * @param int    $teacherId Teacher user ID
     * @param int    $dayOfWeek Day of week (1=Monday to 7=Sunday)
     * @param string $startTime Start time in "HH:MM" format
     * @param string $endTime   End time in "HH:MM" format
     *
     * @return bool True if conflict exists, false otherwise
     */
    public function hasConflict(int $teacherId, int $dayOfWeek, string $startTime, string $endTime): bool;

    /**
     * Check if a schedule has any attendance sessions linked to it.
     *
     * Used for data integrity checks to prevent schedule deletion when attendance
     * has been recorded. Once attendance sessions exist, the schedule becomes
     * part of the historical record and must be preserved.
     *
     * @param int $scheduleId Schedule ID to check
     *
     * @return bool True if schedule has attendance sessions, false otherwise
     */
    public function hasAttendanceSessions(int $scheduleId): bool;

    /**
     * Search schedules by criteria.
     * 
     * @param array{
     *   college_id?: int,
     *   school_id?: int,
     *   class_id?: int,
     *   year_level?: int,
     *   day_of_week?: int,
     *   teacher_id?: int
     * } $criteria
     * @return array<Schedule>
     */
    public function search(array $criteria): array;
}
