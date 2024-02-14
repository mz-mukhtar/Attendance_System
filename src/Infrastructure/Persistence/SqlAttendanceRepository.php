<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Attendance\AttendanceRepositoryInterface;
use App\Domain\Attendance\AttendanceSessionRepositoryInterface;
use PDO;

class SqlAttendanceRepository implements AttendanceRepositoryInterface, \App\Domain\Attendance\TeacherAttendanceRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    // Methods required by AttendanceRepositoryInterface
    public function bulkSaveStudentAttendance(array $attendances): void
    {
        // TODO: Implement for Student Attendance
    }
    public function createSession(\App\Domain\Attendance\AttendanceSession $session): \App\Domain\Attendance\AttendanceSession
    {
        throw new \Exception("Not implemented");
    }
    public function findSession(int $scheduleId, \DateTimeImmutable $date): ?\App\Domain\Attendance\AttendanceSession
    {
        // TODO: Implement for Student Attendance
        return null;
    }
    public function getClassAttendanceStats(int $classId, ?string $startDate, ?string $endDate): array
    {
        return [];
    }
    public function getStudentAttendanceStats(int $studentId, ?string $startDate, ?string $endDate): array
    {
        return [];
    }
    public function isSessionLocked(int $sessionId): bool
    {
        $stmt = $this->pdo->prepare("SELECT status FROM attendance_sessions WHERE id = :id");
        $stmt->execute(['id' => $sessionId]);
        $status = $stmt->fetchColumn();
        return $status === 'locked';
    }
    public function saveStudentAttendance(\App\Domain\Attendance\StudentAttendance $attendance): void
    {
        // TODO: Implement
    }

    // Methods required by TeacherAttendanceRepositoryInterface

    public function existsForSession(int $sessionId): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM teacher_attendance WHERE session_id = :id LIMIT 1");
        $stmt->execute(['id' => $sessionId]);
        return (bool) $stmt->fetch();
    }

    public function findById(int $id): ?\App\Domain\Attendance\TeacherAttendance
    {
        $stmt = $this->pdo->prepare("SELECT * FROM teacher_attendance WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new \App\Domain\Attendance\TeacherAttendance(
            id: (int) $row['id'],
            sessionId: (int) $row['session_id'],
            teacherId: (int) $row['teacher_id'],
            markedByRepId: (int) $row['marked_by_rep_id'],
            arrivalTimestamp: $row['arrival_timestamp'] ? new \DateTimeImmutable($row['arrival_timestamp']) : null,
            systemStatus: \App\Domain\Attendance\TeacherAttendanceStatus::from($row['system_status']),
            isDisputed: (bool) $row['is_disputed'],
            createdAt: new \DateTimeImmutable($row['created_at'])
        );
    }

    public function findBySessionId(int $sessionId): ?\App\Domain\Attendance\TeacherAttendance
    {
        $stmt = $this->pdo->prepare("SELECT * FROM teacher_attendance WHERE session_id = :id");
        $stmt->execute(['id' => $sessionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new \App\Domain\Attendance\TeacherAttendance(
            id: (int) $row['id'],
            sessionId: (int) $row['session_id'],
            teacherId: (int) $row['teacher_id'],
            markedByRepId: (int) $row['marked_by_rep_id'],
            arrivalTimestamp: $row['arrival_timestamp'] ? new \DateTimeImmutable($row['arrival_timestamp']) : null,
            systemStatus: \App\Domain\Attendance\TeacherAttendanceStatus::from($row['system_status']),
            isDisputed: (bool) $row['is_disputed'],
            createdAt: new \DateTimeImmutable($row['created_at'])
        );
    }

    public function save(\App\Domain\Attendance\TeacherAttendance $attendance): \App\Domain\Attendance\TeacherAttendance
    {
        if ($attendance->id) {
            // Update
            $stmt = $this->pdo->prepare("
                UPDATE teacher_attendance 
                SET arrival_timestamp = :arrival, 
                    system_status = :status, 
                    is_disputed = :disputed
                WHERE id = :id
            ");
            $stmt->execute([
                'arrival' => $attendance->arrivalTimestamp?->format('Y-m-d H:i:s'),
                'status' => $attendance->systemStatus->name, // Enum
                'disputed' => (int) $attendance->isDisputed,
                'id' => $attendance->id,
            ]);
            return $attendance;
        } else {
            // Insert
            $stmt = $this->pdo->prepare("
                INSERT INTO teacher_attendance (session_id, teacher_id, marked_by_rep_id, arrival_timestamp, system_status, is_disputed, created_at)
                VALUES (:session_id, :teacher_id, :rep_id, :arrival, :status, :disputed, :created_at)
            ");
            $stmt->execute([
                'session_id' => $attendance->sessionId,
                'teacher_id' => $attendance->teacherId,
                'rep_id' => $attendance->markedByRepId,
                'arrival' => $attendance->arrivalTimestamp?->format('Y-m-d H:i:s'),
                'status' => $attendance->systemStatus->name, // Enum
                'disputed' => (int) $attendance->isDisputed,
                'created_at' => $attendance->createdAt->format('Y-m-d H:i:s'),
            ]);

            // Return new instance with ID (since readonly)
            return new \App\Domain\Attendance\TeacherAttendance(
                id: (int) $this->pdo->lastInsertId(),
                sessionId: $attendance->sessionId,
                teacherId: $attendance->teacherId,
                markedByRepId: $attendance->markedByRepId,
                arrivalTimestamp: $attendance->arrivalTimestamp,
                systemStatus: $attendance->systemStatus,
                isDisputed: $attendance->isDisputed,
                createdAt: $attendance->createdAt
            );
        }
    }

    public function getStatsByCollege(?string $startDate, ?string $endDate): array
    {
        // Calculate stats grouped by College (via Class -> School -> College)
        $sql = "
            SELECT 
                co.id as college_id,
                co.name as college_name,
                COUNT(ta.id) as total_sessions,
                SUM(CASE WHEN ta.system_status = 'ON_TIME' THEN 1 ELSE 0 END) as on_time_count,
                SUM(CASE WHEN ta.system_status = 'LATE' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN ta.system_status = 'ABSENT' THEN 1 ELSE 0 END) as absent_count,
                AVG(CASE 
                    WHEN ta.system_status = 'LATE' AND ta.arrival_timestamp IS NOT NULL THEN 
                        TIMESTAMPDIFF(MINUTE, STR_TO_DATE(CONCAT(ats.date, ' ', sc.start_time), '%Y-%m-%d %H:%i'), ta.arrival_timestamp)
                    ELSE NULL 
                END) as avg_lateness_minutes
            FROM teacher_attendance ta
            JOIN attendance_sessions ats ON ta.session_id = ats.id
            JOIN schedules sc ON ats.schedule_id = sc.id
            JOIN classes cl ON sc.class_id = cl.id
            JOIN schools sch ON cl.school_id = sch.id
            JOIN colleges co ON sch.college_id = co.id
            WHERE 1=1
        ";

        $params = [];
        if ($startDate) {
            $sql .= " AND ats.date >= :start_date";
            $params['start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND ats.date <= :end_date";
            $params['end_date'] = $endDate;
        }

        $sql .= " GROUP BY co.id, co.name ORDER BY on_time_count DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatsBySchool(int $collegeId, ?string $startDate, ?string $endDate): array
    {
        $sql = "
            SELECT 
                sch.id as school_id,
                sch.name as school_name,
                COUNT(ta.id) as total_sessions,
                SUM(CASE WHEN ta.system_status = 'ON_TIME' THEN 1 ELSE 0 END) as on_time_count,
                SUM(CASE WHEN ta.system_status = 'LATE' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN ta.system_status = 'ABSENT' THEN 1 ELSE 0 END) as absent_count,
                AVG(CASE 
                    WHEN ta.system_status = 'LATE' AND ta.arrival_timestamp IS NOT NULL THEN 
                        TIMESTAMPDIFF(MINUTE, STR_TO_DATE(CONCAT(ats.date, ' ', sc.start_time), '%Y-%m-%d %H:%i'), ta.arrival_timestamp)
                    ELSE NULL 
                END) as avg_lateness_minutes
            FROM teacher_attendance ta
            JOIN attendance_sessions ats ON ta.session_id = ats.id
            JOIN schedules sc ON ats.schedule_id = sc.id
            JOIN classes cl ON sc.class_id = cl.id
            JOIN schools sch ON cl.school_id = sch.id
            WHERE sch.college_id = :college_id
        ";

        $params = ['college_id' => $collegeId];
        if ($startDate) {
            $sql .= " AND ats.date >= :start_date";
            $params['start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND ats.date <= :end_date";
            $params['end_date'] = $endDate;
        }

        $sql .= " GROUP BY sch.id, sch.name ORDER BY on_time_count DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatsByTeacher(int $collegeId, ?string $startDate, ?string $endDate): array
    {
        // Teachers belonging to schools in this college
        $sql = "
            SELECT 
                u.id as teacher_id,
                u.name as teacher_name,
                u.title as teacher_title,
                sch.name as school_name,
                COUNT(ta.id) as total_sessions,
                SUM(CASE WHEN ta.system_status = 'ON_TIME' THEN 1 ELSE 0 END) as on_time_count,
                SUM(CASE WHEN ta.system_status = 'LATE' THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN ta.system_status = 'ABSENT' THEN 1 ELSE 0 END) as absent_count,
                AVG(CASE 
                    WHEN ta.system_status = 'LATE' AND ta.arrival_timestamp IS NOT NULL THEN 
                        TIMESTAMPDIFF(MINUTE, STR_TO_DATE(CONCAT(ats.date, ' ', sc.start_time), '%Y-%m-%d %H:%i'), ta.arrival_timestamp)
                    ELSE NULL 
                END) as avg_lateness_minutes
            FROM teacher_attendance ta
            JOIN attendance_sessions ats ON ta.session_id = ats.id
            JOIN schedules sc ON ats.schedule_id = sc.id
            JOIN users u ON sc.teacher_id = u.id
            JOIN schools sch ON u.school_id = sch.id
            WHERE sch.college_id = :college_id
        ";

        $params = ['college_id' => $collegeId];
        if ($startDate) {
            $sql .= " AND ats.date >= :start_date";
            $params['start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND ats.date <= :end_date";
            $params['end_date'] = $endDate;
        }

        $sql .= " GROUP BY u.id, u.name, u.title, sch.name ORDER BY on_time_count DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

class SqlAttendanceSessionRepository implements AttendanceSessionRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }
    public function findById(int $id): ?\App\Domain\Attendance\AttendanceSession
    {
        return null;
    }
    public function save(\App\Domain\Attendance\AttendanceSession $session): \App\Domain\Attendance\AttendanceSession
    {
        return $session;
    }
    public function findOpenSession(int $scheduleId, \DateTimeImmutable $date): ?\App\Domain\Attendance\AttendanceSession
    {
        return null;
    }
    public function findByScheduleAndDate(int $scheduleId, \DateTimeImmutable $date): ?\App\Domain\Attendance\AttendanceSession
    {
        return null;
    }
}
