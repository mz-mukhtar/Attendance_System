<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use DateTimeImmutable;

/**
 * Repository interface for attendance operations (sessions and student attendance).
 */
interface AttendanceRepositoryInterface
{
    /**
     * Find an attendance session by schedule ID and date.
     */
    public function findSession(int $scheduleId, DateTimeImmutable $date): ?AttendanceSession;

    /**
     * Create a new attendance session.
     */
    public function createSession(AttendanceSession $session): AttendanceSession;

    /**
     * Save a single student attendance record.
     */
    public function saveStudentAttendance(StudentAttendance $attendance): void;

    /**
     * Bulk save multiple student attendance records (performance optimization).
     *
     * @param array<StudentAttendance> $attendances
     */
    public function bulkSaveStudentAttendance(array $attendances): void;

    /**
     * Check if a session is locked.
     */
    public function isSessionLocked(int $sessionId): bool;

    /**
     * Get student attendance statistics.
     *
     * @param int         $studentId Student user ID
     * @param string|null $startDate Start date in 'Y-m-d' format (inclusive)
     * @param string|null $endDate   End date in 'Y-m-d' format (inclusive)
     *
     * @return array<string, int|float> Statistics with keys: 'present', 'absent', 'late', 'excused', 'total', 'percentage'
     */
    public function getStudentAttendanceStats(int $studentId, ?string $startDate, ?string $endDate): array;

    /**
     * Get class attendance statistics.
     *
     * @param int         $classId   Academic class ID
     * @param string|null $startDate Start date in 'Y-m-d' format (inclusive)
     * @param string|null $endDate   End date in 'Y-m-d' format (inclusive)
     *
     * @return array<int, array<string, mixed>> List of students with their stats, keyed by student_id
     *                                           Each item: ['student_id' => int, 'present' => int, 'absent' => int, 'late' => int, 'excused' => int, 'total' => int, 'percentage' => float]
     */
    public function getClassAttendanceStats(int $classId, ?string $startDate, ?string $endDate): array;
}

