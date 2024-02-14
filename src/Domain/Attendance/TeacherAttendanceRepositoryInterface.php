<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

/**
 * Repository interface for TeacherAttendance.
 */
interface TeacherAttendanceRepositoryInterface
{
    public function save(TeacherAttendance $attendance): TeacherAttendance;
    public function findById(int $id): ?TeacherAttendance;
    public function findBySessionId(int $sessionId): ?TeacherAttendance;
    public function existsForSession(int $sessionId): bool;

    // Reporting / Scoreboards
    /**
     * @return array<int, array<string, mixed>> Keyed by college_id
     */
    public function getStatsByCollege(?string $startDate, ?string $endDate): array;

    /**
     * @return array<int, array<string, mixed>> Keyed by school_id
     */
    public function getStatsBySchool(int $collegeId, ?string $startDate, ?string $endDate): array;

    /**
     * @return array<int, array<string, mixed>> Keyed by teacher_id
     */
    public function getStatsByTeacher(int $collegeId, ?string $startDate, ?string $endDate): array;
}
