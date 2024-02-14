<?php

declare(strict_types=1);

namespace App\Domain\Organization;

use DateTimeImmutable;

/**
 * College entity – top-level organizational unit.
 */
final class College
{
    public function __construct(
        private readonly int $id,
        private readonly string $name,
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

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
