<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use DateTimeImmutable;

interface AttendanceSessionRepositoryInterface
{
    public function findById(int $id): ?AttendanceSession;

    public function findByScheduleAndDate(int $scheduleId, DateTimeImmutable $date): ?AttendanceSession;

    public function save(AttendanceSession $session): AttendanceSession;
}


