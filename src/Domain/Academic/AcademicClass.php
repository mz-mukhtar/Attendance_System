<?php

declare(strict_types=1);

namespace App\Domain\Academic;

use DateTimeImmutable;

/**
 * Academic class entity representing a class within a school.
 * A class is uniquely identified by school_id + year_level + name (section).
 */
final readonly class AcademicClass
{
    public function __construct(
        public ?int $id,
        public int $schoolId,
        public string $name,
        public int $yearLevel,
        public string $academicYear,
        public DateTimeImmutable $createdAt,
    ) {
    }
}
