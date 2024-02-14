<?php

declare(strict_types=1);

namespace App\Domain\Organization;

use DateTimeImmutable;

/**
 * School entity representing a bottom-level organizational unit within a College.
 */
final class School
{
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly int $collegeId,
        private readonly int $programDurationYears,
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCollegeId(): int
    {
        return $this->collegeId;
    }

    public function getProgramDurationYears(): int
    {
        return $this->programDurationYears;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}

