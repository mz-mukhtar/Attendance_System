<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Application\Audit\AuditContext;
use App\Application\Service\OrganizationService;

/**
 * Super Admin: Manage Colleges (+ compound College Admin creation).
 */
final class DashboardController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly OrganizationService $organizationService,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * GET /admin/colleges – List all colleges
     */
    public function index(): void
    {
        $user = $this->requireAuth();

        if ($user->getRoleId() !== 1) {
            $this->redirect($this->sessionAuth->getDashboardUrl($user->getRoleId()));
            return;
        }

        $colleges = $this->organizationService->getAllColleges();
        $success = $_GET['success'] ?? null;
        $error = $_GET['error'] ?? null;

        $this->render('admin/colleges', [
            'user' => $user,
            'colleges' => $colleges,
            'success' => $success,
            'error' => $error,
            'pageTitle' => 'Manage Colleges – Super Admin',
        ]);
    }

    /**
     * POST /admin/colleges – Create college + admin
     */
    public function createCollege(): void
    {
        $user = $this->requireAuth();

        if ($user->getRoleId() !== 1) {
            $this->redirect('/admin/colleges?error=unauthorized');
            return;
        }

        $collegeName = $_POST['college_name'] ?? '';
        $adminName = $_POST['admin_name'] ?? '';
        $adminEmail = $_POST['admin_email'] ?? '';
        $tempPassword = $_POST['temp_password'] ?? '';

        if (empty($collegeName) || empty($adminName) || empty($adminEmail) || empty($tempPassword)) {
            $this->redirect('/admin/colleges?error=missing_fields');
            return;
        }

        try {
            $auditContext = new AuditContext(
                actorUserId: $user->getId(),
                roleId: $user->getRoleId(),
                correlationId: bin2hex(random_bytes(8)),
                ipAddress: $_SERVER['REMOTE_ADDR'] ?? null,
                userAgent: $_SERVER['HTTP_USER_AGENT'] ?? null,
                timestamp: new \DateTimeImmutable(),
            );

            $this->organizationService->createCollegeWithAdmin(
                actor: $user,
                collegeName: $collegeName,
                adminName: $adminName,
                adminEmail: $adminEmail,
                tempPassword: $tempPassword,
                auditContext: $auditContext,
            );

            $this->redirect('/admin/colleges?success=college_created');
        } catch (\Throwable $e) {
            $this->redirect('/admin/colleges?error=' . urlencode($e->getMessage()));
        }
    }
}
