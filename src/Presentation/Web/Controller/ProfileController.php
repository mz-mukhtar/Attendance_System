<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Domain\User\UserRepositoryInterface;

/**
 * Handles user profile management (password changes).
 */
final class ProfileController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly UserRepositoryInterface $userRepository,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * Show the password change form (GET /profile/change-password)
     */
    public function showChangePassword(): void
    {
        $user = $this->requireAuth();

        $success = $_GET['success'] ?? null;
        $error = $_GET['error'] ?? null;

        $this->render('profile/change_password', [
            'user' => $user,
            'success' => $success,
            'error' => $error,
            'pageTitle' => 'Change Password',
        ]);
    }

    /**
     * Handle password change submission (POST /profile/change-password)
     */
    public function handleChangePassword(): void
    {
        $user = $this->requireAuth();

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $this->redirect('/profile/change-password?error=missing_fields');
            return;
        }

        if (strlen($newPassword) < 8) {
            $this->redirect('/profile/change-password?error=too_short');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $this->redirect('/profile/change-password?error=mismatch');
            return;
        }

        // Verify current password
        if (!$this->userRepository->verifyPassword($user->getId(), $currentPassword)) {
            $this->redirect('/profile/change-password?error=invalid_current');
            return;
        }

        // Update password
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->userRepository->updatePassword($user->getId(), $hash);

        $this->redirect('/profile/change-password?success=password_updated');
    }
}
