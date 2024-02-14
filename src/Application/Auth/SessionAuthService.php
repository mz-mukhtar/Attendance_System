<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use RuntimeException;

/**
 * Session-based authentication service for web interface.
 */
final class SessionAuthService
{
    /** Teacher role ID – teachers cannot log in */
    private const TEACHER_ROLE_ID = 4;

    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {
    }

    /**
     * Start PHP session if not already started.
     */
    public function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Authenticate user and set session variables.
     *
     * @throws RuntimeException if credentials are invalid or teachers attempt login
     */
    public function login(string $email, string $password): User
    {
        $user = $this->userRepository->findByEmail($email);

        if (!$user instanceof User || !$user->isActive()) {
            throw new RuntimeException('Invalid credentials.');
        }

        // Block teacher login
        if ($user->getRoleId() === self::TEACHER_ROLE_ID) {
            throw new RuntimeException('Teachers do not have system access.');
        }

        if (!password_verify($password, $user->getPasswordHash())) {
            throw new RuntimeException('Invalid credentials.');
        }

        $this->startSession();
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['role_id'] = $user->getRoleId();
        $_SESSION['email'] = $user->getEmail();
        $_SESSION['is_password_change_required'] = $user->isPasswordChangeRequired();

        return $user;
    }

    /**
     * Check if force password change is needed.
     */
    public function isPasswordChangeRequired(): bool
    {
        $this->startSession();
        return (bool) ($_SESSION['is_password_change_required'] ?? false);
    }

    /**
     * Clear the password change flag from the session.
     */
    public function clearPasswordChangeFlag(): void
    {
        $this->startSession();
        $_SESSION['is_password_change_required'] = false;
    }

    /**
     * Get the currently authenticated user from session.
     */
    public function getCurrentUser(): ?User
    {
        $this->startSession();

        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        return $this->userRepository->findById((int) $_SESSION['user_id']);
    }

    /**
     * Check if user is authenticated.
     */
    public function isAuthenticated(): bool
    {
        $this->startSession();
        return isset($_SESSION['user_id']);
    }

    /**
     * Logout the current user.
     */
    public function logout(): void
    {
        $this->startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    /**
     * Require authentication, redirect to login if not authenticated.
     */
    public function requireAuth(): User
    {
        $user = $this->getCurrentUser();
        if (!$user instanceof User) {
            header('Location: /login');
            exit;
        }
        return $user;
    }

    /**
     * Get the dashboard URL for a given role.
     */
    public function getDashboardUrl(int $roleId): string
    {
        return match ($roleId) {
            1 => '/admin/colleges',        // SUPER_ADMIN
            2 => '/college/dashboard',     // COLLEGE_ADMIN
            3 => '/school/dashboard',      // SCHOOL_ADMIN
            5 => '/rep/dashboard',         // CLASS_REP
            default => '/login',
        };
    }
}
