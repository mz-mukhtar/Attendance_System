<?php

declare(strict_types=1);

namespace App\Domain\Dispute;

interface DisputeRepositoryInterface
{
    public function findById(int $id): ?Dispute;

    public function findByTeacherAttendanceId(int $teacherAttendanceId): ?Dispute;

    public function save(Dispute $dispute): Dispute;
}

