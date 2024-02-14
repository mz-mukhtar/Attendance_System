<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Domain\Audit\AuditType;
use App\Domain\Organization\College;
use App\Domain\Organization\OrganizationRepositoryInterface;
use App\Domain\Organization\School;
use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use App\Domain\User\UserStatus;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use RuntimeException;

/**
 * Service for managing organizational hierarchy (College → School).
 * Supports compound creation (entity + administrator in a single transaction).
 */
final class OrganizationService
{
    public function __construct(
        private readonly OrganizationRepositoryInterface $repository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly AuditLogger $auditLogger,
        private readonly DataIntegrityGuard $dataIntegrityGuard,
        private readonly PDO $pdo,
    ) {
    }

    // ─── College (Top-Level) ────────────────────────────────────────────

    /**
     * Create a College AND its initial College Admin in a single transaction.
     */
    public function createCollegeWithAdmin(
        User $actor,
        string $collegeName,
        string $adminName,
        string $adminEmail,
        string $tempPassword,
        AuditContext $auditContext,
    ): College {
        // Only Super Admin (role 1) can create colleges
        if ($actor->getRoleId() !== 1) {
            throw new RuntimeException('Only Super Admin can create colleges.');
        }

        $collegeName = trim($collegeName);
        $adminName = trim($adminName);
        $adminEmail = trim($adminEmail);

        if ($collegeName === '') {
            throw new InvalidArgumentException('College name cannot be empty.');
        }
        if ($adminEmail === '' || $adminName === '') {
            throw new InvalidArgumentException('Admin name and email are required.');
        }

        // Check for duplicate admin email
        if ($this->userRepository->findByEmail($adminEmail) !== null) {
            throw new RuntimeException("Email '{$adminEmail}' is already in use.");
        }

        $this->pdo->beginTransaction();

        try {
            // 1. Create College
            $college = new College(
                id: 0,
                name: $collegeName,
                createdAt: new DateTimeImmutable(),
            );
            $savedCollege = $this->repository->saveCollege($college);

            // 2. Create College Admin user
            $adminUser = new User(
                id: 0,
                name: $adminName,
                email: $adminEmail,
                passwordHash: password_hash($tempPassword, PASSWORD_BCRYPT),
                roleId: 2, // COLLEGE_ADMIN
                status: UserStatus::ACTIVE,
                collegeId: $savedCollege->getId(),
                scopeId: $savedCollege->getId(),
                isPasswordChangeRequired: true,
            );
            $this->userRepository->save($adminUser);

            $this->pdo->commit();

            // Audit log
            $this->auditLogger->log(
                context: $auditContext,
                action: 'CREATE_COLLEGE_WITH_ADMIN',
                entityType: 'COLLEGE',
                entityId: (string) $savedCollege->getId(),
                metadata: [
                    'college_name' => $savedCollege->getName(),
                    'admin_email' => $adminEmail,
                ],
                type: AuditType::USER_ACTION,
            );

            return $savedCollege;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ─── School ─────────────────────────────────────────────────────────

    /**
     * Create a School AND its initial School Admin in a single transaction.
     */
    public function createSchoolWithAdmin(
        User $actor,
        int $collegeId,
        string $schoolName,
        int $programDurationYears,
        string $adminName,
        string $adminEmail,
        string $tempPassword,
        AuditContext $auditContext,
    ): School {
        // College Admin (role 2) can only create in their own college
        if ($actor->getRoleId() === 2) {
            if ($actor->getScopeId() !== $collegeId) {
                throw new RuntimeException('You can only create schools in your assigned college.');
            }
        } elseif ($actor->getRoleId() !== 1) {
            throw new RuntimeException('Only Super Admin or College Admin can create schools.');
        }

        $schoolName = trim($schoolName);
        $adminName = trim($adminName);
        $adminEmail = trim($adminEmail);

        if ($schoolName === '') {
            throw new InvalidArgumentException('School name cannot be empty.');
        }
        if ($programDurationYears < 4 || $programDurationYears > 7) {
            throw new InvalidArgumentException('Program duration must be between 4 and 7 years.');
        }
        if ($adminEmail === '' || $adminName === '') {
            throw new InvalidArgumentException('Admin name and email are required.');
        }

        // Verify parent college exists
        $college = $this->repository->findCollegeById($collegeId);
        if (!$college instanceof College) {
            throw new RuntimeException('Parent college not found.');
        }

        // Check for duplicate admin email
        if ($this->userRepository->findByEmail($adminEmail) !== null) {
            throw new RuntimeException("Email '{$adminEmail}' is already in use.");
        }

        $this->pdo->beginTransaction();

        try {
            // 1. Create School
            $school = new School(
                id: 0,
                name: $schoolName,
                collegeId: $collegeId,
                programDurationYears: $programDurationYears,
                createdAt: new DateTimeImmutable(),
            );
            $savedSchool = $this->repository->saveSchool($school);

            // 2. Create School Admin user
            $adminUser = new User(
                id: 0,
                name: $adminName,
                email: $adminEmail,
                passwordHash: password_hash($tempPassword, PASSWORD_BCRYPT),
                roleId: 3, // SCHOOL_ADMIN
                status: UserStatus::ACTIVE,
                schoolId: $savedSchool->getId(),
                scopeId: $savedSchool->getId(),
                isPasswordChangeRequired: true,
            );
            $this->userRepository->save($adminUser);

            $this->pdo->commit();

            // Audit log
            $this->auditLogger->log(
                context: $auditContext,
                action: 'CREATE_SCHOOL_WITH_ADMIN',
                entityType: 'SCHOOL',
                entityId: (string) $savedSchool->getId(),
                metadata: [
                    'school_name' => $savedSchool->getName(),
                    'college_id' => $collegeId,
                    'admin_email' => $adminEmail,
                ],
                type: AuditType::USER_ACTION,
            );

            return $savedSchool;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ─── Queries ────────────────────────────────────────────────────────

    /**
     * Get all colleges.
     *
     * @return array<College>
     */
    public function getAllColleges(): array
    {
        return $this->repository->getAllColleges();
    }

    /**
     * Get schools for a specific college.
     *
     * @return array<School>
     */
    public function getSchoolsByCollege(int $collegeId): array
    {
        return $this->repository->getSchoolsByCollege($collegeId);
    }

    /**
     * Check if a school is locked before performing destructive operations.
     */
    public function ensureSchoolNotLocked(int $schoolId): void
    {
        if ($this->repository->isSchoolLocked($schoolId)) {
            throw new \App\Application\Exception\EntityLockedException(
                'School is locked due to academic activity and cannot be modified or deleted.'
            );
        }
    }
}
