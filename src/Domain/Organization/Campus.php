<?php

declare(strict_types=1);

namespace App\Domain\Organization;

use DateTimeImmutable;

/**
 * Campus entity representing a top-level organizational unit.
 */
final class Campus
{
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly string $code,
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

    public function getCode(): string
    {
        return $this->code;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}

