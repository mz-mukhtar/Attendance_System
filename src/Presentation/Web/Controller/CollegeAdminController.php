<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Application\Audit\AuditContext;
use App\Application\Service\OrganizationService;
use App\Application\Service\AcademicService;

/**
 * College Admin: Manage Schools within their college.
 */
final class CollegeAdminController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly OrganizationService $organizationService,
        private readonly AcademicService $academicService,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * GET /college/dashboard – List schools in the admin's college
     */
    public function index(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        if ($roleId !== 2 && $roleId !== 1) {
            $this->redirect($this->sessionAuth->getDashboardUrl($roleId));
            return;
        }

        // Determine context
        $collegeId = null;
        if ($roleId === 1) {
            // Super Admin: Must provide ?college_id=
            $collegeId = isset($_GET['college_id']) ? (int) $_GET['college_id'] : null;
            if (!$collegeId) {
                $this->redirect('/admin/colleges');
                return;
            }
        } else {
            // College Admin: Use assigned scope
            $collegeId = $user->getScopeId();
        }

        $schools = $collegeId ? $this->organizationService->getSchoolsByCollege($collegeId) : [];
        $success = $_GET['success'] ?? null;
        $error = $_GET['error'] ?? null;

        // Breadcrumbs
        $breadcrumbs = [];
        if ($roleId === 1) {
            $breadcrumbs[] = ['label' => 'All Colleges', 'url' => '/admin/colleges'];
            $breadcrumbs[] = ['label' => 'College Dashboard', 'url' => '#'];
        }

        // Resolve college name for drill-down context
        $collegeName = '';
        if ($roleId === 1 && $collegeId) {
            $allColleges = $this->organizationService->getAllColleges();
            foreach ($allColleges as $c) {
                if ($c->getId() === $collegeId) {
                    $collegeName = $c->getName();
                    break;
                }
            }
        }

        $this->render('college/dashboard', [
            'user' => $user,
            'schools' => $schools,
            'collegeId' => $collegeId,
            'breadcrumbs' => $breadcrumbs,
            'success' => $success,
            'error' => $error,
            'pageTitle' => 'College Dashboard' . ($collegeName ? ' — ' . $collegeName : ''),
            'isDrillDown' => ($roleId === 1),
            'drillDownContext' => $collegeName ?: ('College #' . $collegeId),
        ]);
    }

    /**
     * POST /college/schools – Create school + admin
     */
    public function createSchool(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        if ($roleId !== 2 && $roleId !== 1) {
            $this->redirect('/college/dashboard?error=unauthorized');
            return;
        }

        // Context
        $collegeId = null;
        $redirectUrl = '/college/dashboard';

        // Use context_college_id for redirect (preserves drill-down)
        $contextCollegeId = isset($_POST['context_college_id']) ? (int) $_POST['context_college_id'] : null;

        if ($roleId === 1) {
            $collegeId = $contextCollegeId ?? (isset($_POST['college_id']) ? (int) $_POST['college_id'] : null);
            if ($contextCollegeId) {
                $redirectUrl .= '?college_id=' . $contextCollegeId;
            }
        } else {
            $collegeId = $user->getScopeId();
        }

        if (!$collegeId) {
            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'error=no_college_assigned');
            return;
        }

        $schoolName = $_POST['school_name'] ?? '';
        $duration = (int) ($_POST['duration'] ?? 4);
        $adminName = $_POST['admin_name'] ?? '';
        $adminEmail = $_POST['admin_email'] ?? '';
        $tempPassword = $_POST['temp_password'] ?? '';

        if (empty($schoolName) || empty($adminName) || empty($adminEmail) || empty($tempPassword)) {
            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'error=missing_fields');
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

            $this->organizationService->createSchoolWithAdmin(
                actor: $user,
                collegeId: $collegeId,
                schoolName: $schoolName,
                programDurationYears: $duration,
                adminName: $adminName,
                adminEmail: $adminEmail,
                tempPassword: $tempPassword,
                auditContext: $auditContext,
            );

            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'success=school_created');
        } catch (\Throwable $e) {
            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * POST /college/teachers – Create teacher
     */
    public function createTeacher(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        if ($roleId !== 2 && $roleId !== 1) {
            $this->redirect('/college/dashboard?error=unauthorized');
            return;
        }

        $collegeId = null;
        $redirectUrl = '/college/dashboard';

        // Use context_college_id for redirect (preserves drill-down)
        $contextCollegeId = isset($_POST['context_college_id']) ? (int) $_POST['context_college_id'] : null;

        if ($roleId === 1) {
            $collegeId = isset($_POST['college_id']) ? (int) $_POST['college_id'] : null;
            if ($contextCollegeId) {
                $redirectUrl .= '?college_id=' . $contextCollegeId;
            }
        } else {
            $collegeId = $user->getScopeId();
        }

        if (!$collegeId) {
            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'error=no_college_assigned');
            return;
        }

        $title = $_POST['title'] ?? '';
        $name = $_POST['teacher_name'] ?? '';
        $email = $_POST['teacher_email'] ?? '';
        $officeNumber = $_POST['office_number'] ?? '';
        $officeBuilding = $_POST['office_building'] ?? '';

        if (empty($name) || empty($email)) {
            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'error=missing_fields');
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

            $this->academicService->createTeacher(
                actor: $user,
                collegeId: $collegeId,
                name: $name,
                email: $email,
                title: $title,
                officeNumber: $officeNumber,
                officeBuilding: $officeBuilding,
                auditContext: $auditContext,
            );

            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'success=teacher_created');
        } catch (\Throwable $e) {
            $this->redirect($redirectUrl . (str_contains($redirectUrl, '?') ? '&' : '?') . 'error=' . urlencode($e->getMessage()));
        }
    }
}
