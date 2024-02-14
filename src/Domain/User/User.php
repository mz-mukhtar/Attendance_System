<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * User entity representing an authenticated principal.
 */
final class User
{
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly int $roleId,
        private readonly UserStatus $status,
        private readonly ?int $collegeId = null,
        private readonly ?int $schoolId = null,
        private readonly ?int $assignedClassId = null,
        private readonly bool $isPasswordChangeRequired = false,
        private readonly ?int $scopeId = null,
        private readonly ?string $title = null,
        private readonly ?string $officeNumber = null,
        private readonly ?string $officeBuilding = null,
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

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRoleId(): int
    {
        return $this->roleId;
    }

    public function getCollegeId(): ?int
    {
        return $this->collegeId;
    }

    public function getSchoolId(): ?int
    {
        return $this->schoolId;
    }

    public function getAssignedClassId(): ?int
    {
        return $this->assignedClassId;
    }

    public function isPasswordChangeRequired(): bool
    {
        return $this->isPasswordChangeRequired;
    }

    public function getScopeId(): ?int
    {
        return $this->scopeId;
    }

    public function getStatus(): UserStatus
    {
        return $this->status;
    }

    /**
     * Check if the user account is active and can authenticate.
     */
    public function isActive(): bool
    {
        return $this->status->allowsAuthentication();
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getOfficeNumber(): ?string
    {
        return $this->officeNumber;
    }

    public function getOfficeBuilding(): ?string
    {
        return $this->officeBuilding;
    }
}
