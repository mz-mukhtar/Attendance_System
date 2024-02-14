<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Schedule\Schedule;
use App\Domain\Schedule\ScheduleRepositoryInterface;
use DateTimeImmutable;
use PDO;

class SqlScheduleRepository implements ScheduleRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findById(int $id): ?Schedule
    {
        $stmt = $this->pdo->prepare("SELECT * FROM schedules WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new Schedule(
            id: (int) $row['id'],
            classId: (int) $row['class_id'],
            teacherId: (int) $row['teacher_id'],
            subjectName: $row['subject_name'],
            dayOfWeek: (int) $row['day_of_week'],
            startTime: $row['start_time'],
            endTime: $row['end_time'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            roomNumber: $row['room_number'] ?? null,
        );
    }

    public function hasConflict(int $teacherId, int $dayOfWeek, string $startTime, string $endTime): bool
    {
        // Conflict rule: Two time slots overlap if (StartA < EndB) AND (EndA > StartB)
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM schedules
            WHERE teacher_id = :teacher_id
            AND day_of_week = :day_of_week
            AND (
                (start_time < :end_time AND end_time > :start_time)
            )
        ");
        $stmt->execute([
            'teacher_id' => $teacherId,
            'day_of_week' => $dayOfWeek,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ]);
        return $stmt->fetchColumn() > 0;
    }

    public function hasAttendanceSessions(int $scheduleId): bool
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM attendance_sessions WHERE schedule_id = :id");
        $stmt->execute(['id' => $scheduleId]);
        return $stmt->fetchColumn() > 0;
    }

    public function save(Schedule $schedule): Schedule
    {
        if ($schedule->id === null) {
            // Insert
            $stmt = $this->pdo->prepare("
                INSERT INTO schedules (class_id, teacher_id, subject_name, day_of_week, start_time, end_time, created_at, room_number)
                VALUES (:class_id, :teacher_id, :subject_name, :day_of_week, :start_time, :end_time, :created_at, :room_number)
            ");
            $stmt->execute([
                'class_id' => $schedule->classId,
                'teacher_id' => $schedule->teacherId,
                'subject_name' => $schedule->subjectName,
                'day_of_week' => $schedule->dayOfWeek,
                'start_time' => $schedule->startTime,
                'end_time' => $schedule->endTime,
                'created_at' => $schedule->createdAt->format('Y-m-d H:i:s'),
                'room_number' => $schedule->roomNumber,
            ]);
            $id = (int) $this->pdo->lastInsertId();

            return new Schedule(
                id: $id,
                classId: $schedule->classId,
                teacherId: $schedule->teacherId,
                subjectName: $schedule->subjectName,
                dayOfWeek: $schedule->dayOfWeek,
                startTime: $schedule->startTime,
                endTime: $schedule->endTime,
                createdAt: $schedule->createdAt,
                roomNumber: $schedule->roomNumber,
            );
        }

        return $schedule;
    }
    public function search(array $criteria): array
    {
        $sql = "
            SELECT s.* 
            FROM schedules s
            JOIN classes c ON s.class_id = c.id
            JOIN schools sch ON c.school_id = sch.id
            WHERE 1=1
        ";

        $params = [];

        if (!empty($criteria['college_id'])) {
            $sql .= " AND sch.college_id = :college_id";
            $params['college_id'] = $criteria['college_id'];
        }

        if (!empty($criteria['school_id'])) {
            $sql .= " AND c.school_id = :school_id";
            $params['school_id'] = $criteria['school_id'];
        }

        if (!empty($criteria['year_level'])) {
            $sql .= " AND c.year_level = :year_level";
            $params['year_level'] = $criteria['year_level'];
        }

        if (!empty($criteria['teacher_id'])) {
            $sql .= " AND s.teacher_id = :teacher_id";
            $params['teacher_id'] = $criteria['teacher_id'];
        }

        if (!empty($criteria['day_of_week'])) {
            $sql .= " AND s.day_of_week = :day_of_week";
            $params['day_of_week'] = $criteria['day_of_week'];
        }

        // Add sorting by day and time
        $sql .= " ORDER BY s.day_of_week, s.start_time";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $schedules = [];
        foreach ($rows as $row) {
            $schedules[] = new Schedule(
                id: (int) $row['id'],
                classId: (int) $row['class_id'],
                teacherId: (int) $row['teacher_id'],
                subjectName: $row['subject_name'],
                dayOfWeek: (int) $row['day_of_week'],
                startTime: $row['start_time'],
                endTime: $row['end_time'],
                createdAt: new \DateTimeImmutable($row['created_at']),
                roomNumber: $row['room_number'] ?? null,
            );
        }

        return $schedules;
    }
}
