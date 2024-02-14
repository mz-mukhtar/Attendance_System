<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Domain\Academic\AcademicClass;
use App\Domain\Academic\AcademicRepositoryInterface;
use App\Domain\Audit\AuditType;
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
 * Service for managing academic classes within schools.
 * Supports compound creation (class + class representative).
 */
final class AcademicService
{
    public function __construct(
        private readonly AcademicRepositoryInterface $academicRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly AuditLogger $auditLogger,
        private readonly DataIntegrityGuard $dataIntegrityGuard,
        private readonly PDO $pdo,
    ) {
    }

    /**
     * Create an academic class AND its class representative in a single transaction.
     */
    public function createClassWithRep(
        User $actor,
        int $schoolId,
        string $sectionName,
        int $yearLevel,
        string $academicYear,
        string $repName,
        string $repEmail,
        string $tempPassword,
        AuditContext $auditContext,
    ): AcademicClass {
        // Only School Admin (role 3) for their school, or Super Admin (role 1)
        if ($actor->getRoleId() === 3) {
            if ($actor->getScopeId() !== $schoolId) {
                throw new RuntimeException('You can only create classes in your assigned school.');
            }
        } elseif ($actor->getRoleId() !== 1) {
            throw new RuntimeException('Only Super Admin or School Admin can create classes.');
        }

        $sectionName = trim($sectionName);
        $repName = trim($repName);
        $repEmail = trim($repEmail);

        if ($sectionName === '') {
            throw new InvalidArgumentException('Section name cannot be empty.');
        }
        if ($yearLevel < 1 || $yearLevel > 7) {
            throw new InvalidArgumentException('Year level must be between 1 and 7.');
        }
        if ($academicYear === '') {
            throw new InvalidArgumentException('Academic year cannot be empty.');
        }
        if ($repEmail === '' || $repName === '') {
            throw new InvalidArgumentException('Class representative name and email are required.');
        }

        // Verify school exists
        $school = $this->organizationRepository->findSchoolById($schoolId);
        if (!$school instanceof School) {
            throw new RuntimeException('School not found.');
        }

        // Check for duplicate rep email
        if ($this->userRepository->findByEmail($repEmail) !== null) {
            throw new RuntimeException("Email '{$repEmail}' is already in use.");
        }

        $this->pdo->beginTransaction();

        try {
            // 1. Create Class
            $class = new AcademicClass(
                id: null,
                schoolId: $schoolId,
                name: $sectionName,
                yearLevel: $yearLevel,
                academicYear: $academicYear,
                createdAt: new DateTimeImmutable(),
            );
            $savedClass = $this->academicRepository->saveClass($class);

            // 2. Create Class Rep user
            $repUser = new User(
                id: 0,
                name: $repName,
                email: $repEmail,
                passwordHash: password_hash($tempPassword, PASSWORD_BCRYPT),
                roleId: 5, // CLASS_REP
                status: UserStatus::ACTIVE,
                schoolId: $schoolId,
                assignedClassId: $savedClass->id,
                isPasswordChangeRequired: true,
            );
            $this->userRepository->save($repUser);

            $this->pdo->commit();

            // Audit log
            $this->auditLogger->log(
                context: $auditContext,
                action: 'CREATE_CLASS_WITH_REP',
                entityType: 'ACADEMIC_CLASS',
                entityId: (string) $savedClass->id,
                metadata: [
                    'class_name' => $savedClass->name,
                    'year_level' => $savedClass->yearLevel,
                    'school_id' => $schoolId,
                    'rep_email' => $repEmail,
                ],
                type: AuditType::USER_ACTION,
            );

            return $savedClass;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Get all classes for a school, grouped by year level.
     *
     * @return array<int, array<AcademicClass>>  Key = year_level
     */
    public function getClassesBySchoolGrouped(int $schoolId): array
    {
        $classes = $this->academicRepository->findClassesBySchool($schoolId);
        $grouped = [];
        foreach ($classes as $class) {
            $grouped[$class->yearLevel][] = $class;
        }
        ksort($grouped);
        return $grouped;
    }

    /**
     * Create a teacher record (College Level).
     */
    public function createTeacher(
        User $actor,
        int $collegeId,
        string $title,
        string $name,
        string $email,
        string $officeNumber,
        string $officeBuilding,
        AuditContext $auditContext,
    ): User {
        // College Admin (role 2) or Super Admin (role 1)
        if ($actor->getRoleId() === 2) {
            if ($actor->getScopeId() !== $collegeId) {
                throw new RuntimeException('You can only manage teachers in your assigned college.');
            }
        } elseif ($actor->getRoleId() !== 1) {
            throw new RuntimeException('Only Super Admin or College Admin can create teachers.');
        }

        $name = trim($name);
        $email = trim($email);

        if ($name === '' || $email === '') {
            throw new InvalidArgumentException('Teacher name and email are required.');
        }

        // Check for duplicate email
        if ($this->userRepository->findByEmail($email) !== null) {
            throw new RuntimeException("Email '{$email}' is already in use.");
        }

        // Teachers get a dummy password hash – they can never log in
        $teacher = new User(
            id: 0,
            name: $name,
            email: $email,
            passwordHash: password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
            roleId: 4, // TEACHER
            status: UserStatus::ACTIVE,
            collegeId: $collegeId,
            schoolId: null, // Teachers belong to College now
            scopeId: $collegeId,
            title: $title,
            officeNumber: $officeNumber,
            officeBuilding: $officeBuilding,
        );

        $savedTeacher = $this->userRepository->save($teacher);

        $this->auditLogger->log(
            context: $auditContext,
            action: 'CREATE_TEACHER',
            entityType: 'USER',
            entityId: (string) $savedTeacher->getId(),
            metadata: [
                'name' => $name,
                'email' => $email,
                'college_id' => $collegeId,
            ],
            type: AuditType::USER_ACTION,
        );

        return $savedTeacher;
    }
}
