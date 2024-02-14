<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Domain\User\UserRepositoryInterface;

/**
 * Handles forced password change on first login.
 */
final class PasswordSetupController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly UserRepositoryInterface $userRepository,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * Show the password setup form (GET /auth/setup-password)
     */
    public function show(): void
    {
        $user = $this->requireAuth();

        // Only show this page if password change is required
        if (!$this->sessionAuth->isPasswordChangeRequired()) {
            $this->redirect($this->sessionAuth->getDashboardUrl($user->getRoleId()));
            return;
        }

        $error = $_GET['error'] ?? null;
        $this->render('auth/setup_password', [
            'user' => $user,
            'error' => $error,
        ]);
    }

    /**
     * Handle password change submission (POST /auth/setup-password)
     */
    public function handleSetup(): void
    {
        $user = $this->requireAuth();

        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($newPassword) || empty($confirmPassword)) {
            $this->redirect('/auth/setup-password?error=missing_fields');
            return;
        }

        if (strlen($newPassword) < 8) {
            $this->redirect('/auth/setup-password?error=too_short');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $this->redirect('/auth/setup-password?error=mismatch');
            return;
        }

        // Update password and clear the flag
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->userRepository->updatePassword($user->getId(), $hash);
        $this->userRepository->clearPasswordChangeFlag($user->getId());
        $this->sessionAuth->clearPasswordChangeFlag();

        // Redirect to their dashboard
        $this->redirect($this->sessionAuth->getDashboardUrl($user->getRoleId()));
    }
}
