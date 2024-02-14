<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Application\Service\ReportingService;
use App\Application\Service\OrganizationService; // For breadcrumbs fetching names

/**
 * Reports Controller: Handles hierarchical scoreboard reporting.
 */
final class ReportsController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly ReportingService $reportingService,
        private readonly OrganizationService $organizationService,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * GET /admin/reports
     * Context-aware reporting dashboard.
     */
    public function index(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        // 1. Determine Context & Level
        // Level 1: All Colleges (Super Admin view)
        // Level 2: All Schools in a College (College Admin view or Super Admin drill-down)
        // Level 3: All Teachers in a School (School Admin view or drill-down)

        $contextCollegeId = null;
        $contextSchoolId = null;
        $reportLevel = 'colleges'; // Default
        $data = [];
        $title = 'Reports';

        if ($roleId === 1) {
            // Super Admin
            if (isset($_GET['school_id'])) {
                $contextSchoolId = (int) $_GET['school_id'];
                $reportLevel = 'teachers';
            } elseif (isset($_GET['college_id'])) {
                $contextCollegeId = (int) $_GET['college_id'];
                $reportLevel = 'schools';
            } else {
                $reportLevel = 'colleges';
            }
        } elseif ($roleId === 2) {
            // College Admin
            $contextCollegeId = $user->getScopeId();
            if (isset($_GET['school_id'])) {
                $contextSchoolId = (int) $_GET['school_id'];
                $reportLevel = 'teachers';
            } else {
                $reportLevel = 'schools';
            }
        } elseif ($roleId === 3) {
            // School Admin
            $contextSchoolId = $user->getScopeId();
            $reportLevel = 'teachers';
        } else {
            // Others (Teacher/Student) - Redirect or show minimal?
            $this->redirect($this->sessionAuth->getDashboardUrl($roleId));
            return;
        }

        // 2. Fetch Data based on Level
        // TODO: Time range filtering (start_date, end_date props)
        $start = $_GET['start_date'] ?? null; // e.g. 2023-01-01
        $end = $_GET['end_date'] ?? null;

        if ($reportLevel === 'colleges') {
            $data = $this->reportingService->getCollegeRankings($start, $end);
            $title = 'College Rankings';
        } elseif ($reportLevel === 'schools') {
            // If contextCollegeId is missing here (shouldn't happen for Role 2), handle it
            if (!$contextCollegeId && $roleId === 1) {
                // If super admin manually hacked URL without ID, go back to top
                $this->redirect('/admin/reports');
                return;
            }
            $data = $this->reportingService->getSchoolRankings($contextCollegeId, $start, $end);
            $title = 'Department Rankings';
        } elseif ($reportLevel === 'teachers') {
            if ($contextSchoolId) {
                $data = $this->reportingService->getTeacherRankingsBySchool($contextSchoolId, $start, $end);
                $title = 'Teacher Rankings';
            } elseif ($contextCollegeId) {
                $data = $this->reportingService->getTeacherRankings($contextCollegeId, $start, $end);
                $title = 'Teacher Rankings (All Departments)';
            }
        }

        // Breadcrumbs
        $breadcrumbs = [];
        $breadcrumbs[] = ['label' => 'Reports', 'url' => '/admin/reports'];
        if ($contextCollegeId && $roleId === 1) {
            $breadcrumbs[] = ['label' => 'College', 'url' => '/admin/reports?college_id=' . $contextCollegeId];
        }
        if ($contextSchoolId) {
            # breadcrumbs logic could fetch school name if we had OrganizationService->getSchool($id) exposed
            // For now, simplify
            $breadcrumbs[] = ['label' => 'School', 'url' => '#'];
        }

        $this->render('admin/reports', [
            'user' => $user,
            'roleId' => $roleId,
            'data' => $data,
            'reportLevel' => $reportLevel,
            'contextCollegeId' => $contextCollegeId,
            'contextSchoolId' => $contextSchoolId,
            'pageTitle' => $title,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
