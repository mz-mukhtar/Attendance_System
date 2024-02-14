<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Domain\User\UserRepositoryInterface;

/**
 * Web controller for login page.
 */
final class LoginController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly UserRepositoryInterface $userRepository,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * Show login page (GET /login)
     */
    public function show(): void
    {
        // If already logged in, redirect to dashboard
        if ($this->sessionAuth->isAuthenticated()) {
            if ($this->sessionAuth->isPasswordChangeRequired()) {
                $this->redirect('/auth/setup-password');
                return;
            }
            $user = $this->sessionAuth->getCurrentUser();
            if ($user) {
                $this->redirect($this->sessionAuth->getDashboardUrl($user->getRoleId()));
                return;
            }
        }

        $error = $_GET['error'] ?? null;
        $errorMessages = [
            'missing_fields' => 'Please enter both email and password.',
            'invalid_credentials' => 'Invalid email or password.',
            'teacher_blocked' => 'Teachers do not have system access.',
        ];
        $errorMessage = isset($error) ? ($errorMessages[$error] ?? $error) : null;

        $this->render('login', ['error' => $errorMessage]);
    }

    /**
     * Handle login form submission (POST /login)
     */
    public function handleLogin(): void
    {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $this->redirect('/login?error=missing_fields');
            return;
        }

        try {
            $user = $this->sessionAuth->login($email, $password);

            // Check if password change is required
            if ($user->isPasswordChangeRequired()) {
                $this->redirect('/auth/setup-password');
                return;
            }

            // Redirect based on role
            $this->redirect($this->sessionAuth->getDashboardUrl($user->getRoleId()));
        } catch (\RuntimeException $e) {
            $errorCode = str_contains($e->getMessage(), 'Teachers') ? 'teacher_blocked' : 'invalid_credentials';
            $this->redirect('/login?error=' . $errorCode);
        }
    }

    /**
     * Handle logout (GET /logout)
     */
    public function logout(): void
    {
        $this->sessionAuth->logout();
        $this->redirect('/login');
    }
}
