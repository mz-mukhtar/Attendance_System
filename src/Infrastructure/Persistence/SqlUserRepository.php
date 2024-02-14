<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use App\Domain\User\UserStatus;
use PDO;

final class SqlUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function save(User $user): User
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO users (name, email, password_hash, role_id, status, college_id, school_id, assigned_class_id, is_password_change_required, scope_id, title, office_number, office_building)
            VALUES (:name, :email, :password_hash, :role_id, :status, :college_id, :school_id, :assigned_class_id, :is_password_change_required, :scope_id, :title, :office_number, :office_building)
        ');
        $stmt->execute([
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'role_id' => $user->getRoleId(),
            'status' => $user->getStatus()->value,
            'college_id' => $user->getCollegeId(),
            'school_id' => $user->getSchoolId(),
            'assigned_class_id' => $user->getAssignedClassId(),
            'is_password_change_required' => $user->isPasswordChangeRequired() ? 1 : 0,
            'scope_id' => $user->getScopeId(),
            'title' => $user->getTitle(),
            'office_number' => $user->getOfficeNumber(),
            'office_building' => $user->getOfficeBuilding(),
        ]);

        $id = (int) $this->pdo->lastInsertId();

        return new User(
            id: $id,
            name: $user->getName(),
            email: $user->getEmail(),
            passwordHash: $user->getPasswordHash(),
            roleId: $user->getRoleId(),
            status: $user->getStatus(),
            collegeId: $user->getCollegeId(),
            schoolId: $user->getSchoolId(),
            assignedClassId: $user->getAssignedClassId(),
            isPasswordChangeRequired: $user->isPasswordChangeRequired(),
            scopeId: $user->getScopeId(),
            title: $user->getTitle(),
            officeNumber: $user->getOfficeNumber(),
            officeBuilding: $user->getOfficeBuilding(),
        );
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $passwordHash, 'id' => $userId]);
    }

    public function verifyPassword(int $userId, string $password): bool
    {
        $stmt = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute(['id' => $userId]);
        $hash = $stmt->fetchColumn();

        if ($hash === false) {
            return false;
        }

        return password_verify($password, $hash);
    }

    public function clearPasswordChangeFlag(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET is_password_change_required = FALSE WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            name: (string) ($row['name'] ?? ''),
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            roleId: (int) $row['role_id'],
            status: UserStatus::from((string) $row['status']),
            collegeId: $row['college_id'] !== null ? (int) $row['college_id'] : null,
            schoolId: $row['school_id'] !== null ? (int) $row['school_id'] : null,
            assignedClassId: isset($row['assigned_class_id']) && $row['assigned_class_id'] !== null ? (int) $row['assigned_class_id'] : null,
            isPasswordChangeRequired: (bool) ($row['is_password_change_required'] ?? false),
            scopeId: isset($row['scope_id']) && $row['scope_id'] !== null ? (int) $row['scope_id'] : null,
            title: $row['title'] ?? null,
            officeNumber: $row['office_number'] ?? null,
            officeBuilding: $row['office_building'] ?? null,
        );
    }
}
