<?php

declare(strict_types=1);

namespace App\Domain\User;

interface UserRepositoryInterface
{
    /**
     * Find a user by email address.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Find a user by ID.
     */
    public function findById(int $id): ?User;

    /**
     * Persist a new user and return it with an assigned ID.
     */
    public function save(User $user): User;

    /**
     * Update the password hash for a user.
     */
    public function updatePassword(int $userId, string $passwordHash): void;

    /**
     * Verify a password against the stored hash.
     */
    public function verifyPassword(int $userId, string $password): bool;

    /**
     * Clear the is_password_change_required flag.
     */
    public function clearPasswordChangeFlag(int $userId): void;
}
