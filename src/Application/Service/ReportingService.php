<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Application\Exception\UnauthorizedScopeException;
use App\Domain\Academic\AcademicClass;
use App\Domain\Academic\AcademicRepositoryInterface;
use App\Domain\Attendance\AttendanceRepositoryInterface;
use App\Domain\Audit\AuditType;
use App\Domain\Organization\OrganizationRepositoryInterface;
use App\Domain\Schedule\Schedule;
use App\Domain\Schedule\ScheduleRepositoryInterface;
use App\Domain\User\User;
use InvalidArgumentException;
use RuntimeException;

/**
 * Service for generating attendance reports and analytics.
 */
final class ReportingService
{
    public function __construct(
        private readonly AttendanceRepositoryInterface $attendanceRepository,
        private readonly \App\Domain\Attendance\TeacherAttendanceRepositoryInterface $teacherAttendanceRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly AcademicRepositoryInterface $academicRepository,
        private readonly ScheduleRepositoryInterface $scheduleRepository,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    /**
     * Get student attendance report.
     *
     * @param User        $actor     The user requesting the report
     * @param int         $studentId Student user ID
     * @param string|null $start     Start date in 'Y-m-d' format (optional)
     * @param string|null $end       End date in 'Y-m-d' format (optional)
     *
     * @return array<string, int|float> Statistics with keys: 'present', 'absent', 'late', 'excused', 'total', 'percentage'
     *
     * @throws UnauthorizedScopeException if actor lacks permission
     * @throws InvalidArgumentException if date format is invalid
     */
    public function getStudentReport(
        User $actor,
        int $studentId,
        ?string $start = null,
        ?string $end = null,
        ?AuditContext $auditContext = null,
    ): array {
        // Scope validation
        $this->validateStudentReportScope($actor, $studentId);

        // Validate date formats if provided
        if ($start !== null) {
            $this->validateDate($start);
        }
        if ($end !== null) {
            $this->validateDate($end);
        }

        // Get statistics
        $stats = $this->attendanceRepository->getStudentAttendanceStats($studentId, $start, $end);

        // Audit logging
        $this->auditLogger->log(
            context: $auditContext,
            action: 'VIEW_REPORT',
            entityType: 'STUDENT_REPORT',
            entityId: (string) $studentId,
            metadata: [
                'student_id' => $studentId,
                'start_date' => $start,
                'end_date' => $end,
                'report_type' => 'student',
            ],
            type: AuditType::USER_ACTION,
        );

        return $stats;
    }

    /**
     * Get class attendance report.
     *
     * @param User        $actor   The user requesting the report
     * @param int         $classId Academic class ID
     * @param string|null $start   Start date in 'Y-m-d' format (optional)
     * @param string|null $end     End date in 'Y-m-d' format (optional)
     *
     * @return array<int, array<string, mixed>> List of students with their stats
     *
     * @throws UnauthorizedScopeException if actor lacks permission
     * @throws InvalidArgumentException if date format is invalid
     * @throws RuntimeException if class not found
     */
    public function getClassReport(
        User $actor,
        int $classId,
        ?string $start = null,
        ?string $end = null,
        ?AuditContext $auditContext = null,
    ): array {
        // Validate class exists
        $class = $this->academicRepository->findClassById($classId);
        if (!$class instanceof AcademicClass) {
            throw new RuntimeException('Class not found.');
        }

        // Scope validation
        $this->validateClassReportScope($actor, $class);

        // Validate date formats if provided
        if ($start !== null) {
            $this->validateDate($start);
        }
        if ($end !== null) {
            $this->validateDate($end);
        }

        // Get statistics
        $stats = $this->attendanceRepository->getClassAttendanceStats($classId, $start, $end);

        // Audit logging
        $this->auditLogger->log(
            context: $auditContext,
            action: 'VIEW_REPORT',
            entityType: 'CLASS_REPORT',
            entityId: (string) $classId,
            metadata: [
                'class_id' => $classId,
                'school_id' => $class->schoolId,
                'start_date' => $start,
                'end_date' => $end,
                'report_type' => 'class',
                'student_count' => count($stats),
            ],
            type: AuditType::USER_ACTION,
        );

        return $stats;
    }

    /**
     * Validate that the actor has permission to view a student report.
     *
     * Rules:
     * - Student: Can only view THEIR OWN stats
     * - Teacher: Can view stats for students in their classes
     * - School Admin: Can view stats for any student in their school
     * - Super Admin: Can view any student's stats
     *
     * @throws UnauthorizedScopeException if scope validation fails
     */
    private function validateStudentReportScope(User $actor, int $studentId): void
    {
        $isSuperAdmin = $this->isSuperAdmin($actor->getRoleId());
        $isSchoolAdmin = $this->isSchoolAdmin($actor->getRoleId());
        $isTeacher = $this->isTeacher($actor->getRoleId());
        $isStudent = $this->isStudent($actor->getRoleId());

        // Super Admin: Allow all
        if ($isSuperAdmin) {
            return;
        }

        // Student: Can only view their own stats
        if ($isStudent) {
            if ($actor->getId() !== $studentId) {
                throw new UnauthorizedScopeException(
                    'Students can only view their own attendance statistics.'
                );
            }

            return;
        }

        // Teacher: Can view stats for students in their classes
        if ($isTeacher) {
            // TODO: Implement check to verify student is in a class taught by this teacher
            // For now, we'll allow it (this would require checking schedules and class enrollments)
            // In a real implementation, you'd query: "Does this teacher have any schedules for classes containing this student?"
            return;
        }

        // School Admin: Can view stats for any student in their school
        if ($isSchoolAdmin) {
            $actorSchoolId = $actor->getSchoolId();
            if ($actorSchoolId === null) {
                throw new UnauthorizedScopeException(
                    'School Admin must have an assigned school to view student reports.'
                );
            }

            // TODO: Implement check to verify student belongs to the school
            // For now, we'll allow it (this would require checking student-school relationship)
            // In a real implementation, you'd query: "Does this student belong to a class in this school?"
            return;
        }

        // Others: Not authorized
        throw new UnauthorizedScopeException(
            'Only Super Admin, School Admin, Teacher, or the student themselves can view student reports.'
        );
    }

    /**
     * Validate that the actor has permission to view a class report.
     *
     * Rules:
     * - Teacher: Can view if they teach the class
     * - School Admin: Can view if class is in their school
     * - Super Admin: Can view any class report
     * - Student: CANNOT view class-wide reports
     *
     * @throws UnauthorizedScopeException if scope validation fails
     */
    private function validateClassReportScope(User $actor, AcademicClass $class): void
    {
        $isSuperAdmin = $this->isSuperAdmin($actor->getRoleId());
        $isSchoolAdmin = $this->isSchoolAdmin($actor->getRoleId());
        $isTeacher = $this->isTeacher($actor->getRoleId());
        $isStudent = $this->isStudent($actor->getRoleId());

        // Student: CANNOT view class-wide reports
        if ($isStudent) {
            throw new UnauthorizedScopeException(
                'Students cannot view class-wide attendance reports.'
            );
        }

        // Super Admin: Allow all
        if ($isSuperAdmin) {
            return;
        }

        // School Admin: Can view if class is in their school
        if ($isSchoolAdmin) {
            $actorSchoolId = $actor->getSchoolId();
            if ($actorSchoolId === null) {
                throw new UnauthorizedScopeException(
                    'School Admin must have an assigned school to view class reports.'
                );
            }

            if ($class->schoolId !== $actorSchoolId) {
                throw new UnauthorizedScopeException(
                    "School Admin can only view reports for classes in their assigned school (ID: {$actorSchoolId})."
                );
            }

            return;
        }

        // Teacher: Can view if they teach the class
        if ($isTeacher) {
            // Check if teacher has any schedules for this class
            $schedules = $this->getSchedulesForClass($class->id ?? 0);
            $teacherHasSchedule = false;

            foreach ($schedules as $schedule) {
                if ($schedule->teacherId === $actor->getId()) {
                    $teacherHasSchedule = true;
                    break;
                }
            }

            if (!$teacherHasSchedule) {
                throw new UnauthorizedScopeException(
                    'Teachers can only view reports for classes they teach.'
                );
            }

            return;
        }

        // Others: Not authorized
        throw new UnauthorizedScopeException(
            'Only Super Admin, School Admin, or Teachers can view class reports.'
        );
    }

    /**
     * Get all schedules for a class.
     *
     * TODO: This requires a method in ScheduleRepositoryInterface:
     * - Add `findByClassId(int $classId): array<Schedule>` to ScheduleRepositoryInterface
     * - Then implement: return $this->scheduleRepository->findByClassId($classId);
     *
     * For now, this is a placeholder that will cause teacher validation to fail.
     * Teachers will need to wait until the repository method is implemented.
     *
     * @return array<Schedule>
     */
    private function getSchedulesForClass(int $classId): array
    {
        // TODO: Implement when ScheduleRepositoryInterface::findByClassId() is available
        // return $this->scheduleRepository->findByClassId($classId);
        return [];
    }

    /**
     * Validate date format is 'Y-m-d'.
     *
     * @throws InvalidArgumentException if format is invalid
     */
    private function validateDate(string $date): void
    {
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException(
                "Invalid date format. Expected 'Y-m-d' (e.g., '2023-10-27'), got: '{$date}'."
            );
        }
    }

    // ------------------------------------------------------------------------
    // Scoreboard Reporting
    // ------------------------------------------------------------------------

    /**
     * Get College Rankings (Punctuality & Lateness).
     */
    public function getCollegeRankings(?string $start = null, ?string $end = null): array
    {
        return $this->teacherAttendanceRepository->getStatsByCollege($start, $end);
    }

    /**
     * Get School Rankings within a College.
     */
    public function getSchoolRankings(int $collegeId, ?string $start = null, ?string $end = null): array
    {
        return $this->teacherAttendanceRepository->getStatsBySchool($collegeId, $start, $end);
    }

    /**
     * Get Teacher Rankings within a College.
     */
    public function getTeacherRankings(int $collegeId, ?string $start = null, ?string $end = null): array
    {
        return $this->teacherAttendanceRepository->getStatsByTeacher($collegeId, $start, $end);
    }

    /**
     * Get Teacher Rankings for a specific school.
     */
    public function getTeacherRankingsBySchool(int $schoolId, ?string $start = null, ?string $end = null): array
    {
        $school = $this->organizationRepository->findSchoolById($schoolId);
        if (!$school) {
            return [];
        }

        $stats = $this->teacherAttendanceRepository->getStatsByTeacher($school->getCollegeId(), $start, $end);

        // Filter by school name provided in stats
        return array_values(array_filter($stats, fn($s) => ($s['school_name'] ?? '') === $school->getName()));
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
        return $roleId === 4; // Placeholder
    }

    /**
     * Check if a roleId corresponds to Student.
     *
     * TODO: Implement proper roleId to Role enum mapping.
     */
    private function isStudent(int $roleId): bool
    {
        return $roleId === 6; // Placeholder - assumes Student has roleId = 6
    }
}

