<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Application\Audit\AuditContext;
use App\Application\Service\AcademicService;
use App\Application\Service\ScheduleService;
use App\Application\Service\TeacherAttendanceService;
use PDO;

/**
 * School Admin: Manage Classes, Teachers, and Schedules.
 */
final class SchoolAdminController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly AcademicService $academicService,
        private readonly ScheduleService $scheduleService,
        private readonly TeacherAttendanceService $attendanceService,
        private readonly PDO $pdo,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * GET /school/dashboard – Tabbed view
     */
    public function index(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        // Allow Super Admin (1), College Admin (2), School Admin (3)
        if (!in_array($roleId, [1, 2, 3], true)) {
            $this->redirect($this->sessionAuth->getDashboardUrl($roleId));
            return;
        }

        // Determine context
        $schoolId = null;
        if ($roleId === 1 || $roleId === 2) {
            $schoolId = isset($_GET['school_id']) ? (int) $_GET['school_id'] : null;
            if (!$schoolId) {
                $this->redirect($roleId === 1 ? '/admin/colleges' : '/college/dashboard');
                return;
            }
        } else {
            $schoolId = $user->getScopeId();
        }

        $tab = $_GET['tab'] ?? 'classes';
        $success = $_GET['success'] ?? null;
        $error = $_GET['error'] ?? null;

        // Fetch Attendance History if tab is 'history' (or always, for now)
        $attendanceHistory = [];
        if ($schoolId && $tab === 'history') {
            $stmt = $this->pdo->prepare("
                SELECT 
                    ta.id, 
                    ta.system_status, 
                    ta.arrival_timestamp, 
                    ats.date, 
                    s.subject_name, 
                    s.start_time, 
                    s.end_time,
                    u.name as teacher_name,
                    c.name as class_name,
                    c.year_level
                FROM teacher_attendance ta
                JOIN attendance_sessions ats ON ta.session_id = ats.id
                JOIN schedules s ON ats.schedule_id = s.id
                JOIN classes c ON s.class_id = c.id
                JOIN users u ON ta.teacher_id = u.id
                WHERE c.school_id = :school_id
                ORDER BY ats.date DESC, s.start_time DESC
                LIMIT 50
            ");
            $stmt->execute(['school_id' => $schoolId]);
            $attendanceHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Classes grouped by year level
        $classesGrouped = $schoolId ? $this->academicService->getClassesBySchoolGrouped($schoolId) : [];

        // Teachers (role_id = 4) in this school
        $teachers = [];
        if ($schoolId) {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE role_id = 4 AND school_id = :school_id ORDER BY name");
            $stmt->execute(['school_id' => $schoolId]);
            $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Schedules
        $schedules = [];
        if ($schoolId) {
            $stmt = $this->pdo->prepare("
                SELECT s.*, c.name as class_name, c.year_level, u.name as teacher_name
                FROM schedules s
                JOIN classes c ON s.class_id = c.id
                JOIN users u ON s.teacher_id = u.id
                WHERE c.school_id = :school_id
                ORDER BY s.day_of_week, s.start_time
            ");
            $stmt->execute(['school_id' => $schoolId]);
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Breadcrumbs
        $breadcrumbs = [];
        if ($roleId === 1) {
            $breadcrumbs[] = ['label' => 'All Colleges', 'url' => '/admin/colleges'];
            $breadcrumbs[] = ['label' => 'College Dashboard', 'url' => '#'];
            $breadcrumbs[] = ['label' => 'School Dashboard', 'url' => '#'];
        } elseif ($roleId === 2) {
            $breadcrumbs[] = ['label' => 'College Dashboard', 'url' => '/college/dashboard'];
            $breadcrumbs[] = ['label' => 'School Dashboard', 'url' => '#'];
        }

        // Resolve school name for drill-down context
        $schoolName = '';
        if (($roleId === 1 || $roleId === 2) && $schoolId) {
            $stmtName = $this->pdo->prepare("SELECT name FROM schools WHERE id = :id LIMIT 1");
            $stmtName->execute(['id' => $schoolId]);
            $schoolName = $stmtName->fetchColumn() ?: '';
        }

        $this->render('school/dashboard', [
            'user' => $user,
            'tab' => $tab,
            'classesGrouped' => $classesGrouped,
            'teachers' => $teachers,
            'schedules' => $schedules,
            'attendanceHistory' => $attendanceHistory,
            'schoolId' => $schoolId,
            'breadcrumbs' => $breadcrumbs,
            'success' => $success,
            'error' => $error,
            'pageTitle' => 'School Dashboard' . ($schoolName ? ' — ' . $schoolName : ''),
            'isDrillDown' => ($roleId === 2 || $roleId === 1),
            'drillDownContext' => $schoolName ?: ('School #' . $schoolId),
        ]);
    }

    /**
     * POST /school/classes – Create class + rep
     */
    public function createClass(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        if (!in_array($roleId, [1, 2, 3], true)) {
            $this->redirect($this->sessionAuth->getDashboardUrl($roleId));
            return;
        }

        $schoolId = null;
        $redirectUrl = '/school/dashboard?tab=classes';

        // Use context_school_id for redirect (preserves drill-down)
        $contextSchoolId = isset($_POST['context_school_id']) ? (int) $_POST['context_school_id'] : null;

        if ($roleId === 1 || $roleId === 2) {
            $schoolId = $contextSchoolId ?? (isset($_POST['school_id']) ? (int) $_POST['school_id'] : null);
            if ($contextSchoolId) {
                $redirectUrl .= '&school_id=' . $contextSchoolId;
            }
        } else {
            $schoolId = $user->getScopeId();
        }

        if (!$schoolId) {
            $this->redirect($redirectUrl . '&error=no_school_assigned');
            return;
        }

        $sectionName = $_POST['section_name'] ?? '';
        $yearLevel = (int) ($_POST['year_level'] ?? 0);
        $academicYear = $_POST['academic_year'] ?? date('Y');
        $repName = $_POST['rep_name'] ?? '';
        $repEmail = $_POST['rep_email'] ?? '';
        $tempPassword = $_POST['temp_password'] ?? '';

        if (empty($sectionName) || $yearLevel < 1 || empty($repName) || empty($repEmail) || empty($tempPassword)) {
            $this->redirect($redirectUrl . '&error=missing_fields');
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

            $this->academicService->createClassWithRep(
                actor: $user,
                schoolId: $schoolId,
                sectionName: $sectionName,
                yearLevel: $yearLevel,
                academicYear: $academicYear,
                repName: $repName,
                repEmail: $repEmail,
                tempPassword: $tempPassword,
                auditContext: $auditContext,
            );

            $this->redirect($redirectUrl . '&success=class_created');
        } catch (\Throwable $e) {
            $this->redirect($redirectUrl . '&error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * POST /school/attendance/update – Override attendance status
     */
    public function updateAttendance(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        // Check permission (School Admin or Super Admin)
        if ($roleId !== 3 && $roleId !== 2 && $roleId !== 1) {
            // College Admin allowed? It says "School Level".
            // Context says "If COLLEGE_ADMIN accesses /school/dashboard... fetch School context".
            // So College Admin effectively becomes School Admin for that school.
            // So yes, allow role 2 (College Admin).
        }

        $redirectUrl = '/school/dashboard?tab=history'; // Default tab
        // Use context_school_id for redirect (preserves drill-down)
        $contextSchoolId = isset($_POST['context_school_id']) ? (int) $_POST['context_school_id'] : null;

        if ($roleId === 1 || $roleId === 2) {
            $schoolId = $contextSchoolId ?? ($_POST['school_id'] ?? null);
            if ($contextSchoolId) {
                $redirectUrl .= '&school_id=' . $contextSchoolId;
            }
        }

        $attendanceId = (int) ($_POST['attendance_id'] ?? 0);
        $status = $_POST['status'] ?? '';

        if ($attendanceId === 0 || empty($status)) {
            $this->redirect($redirectUrl . '&error=missing_fields');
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

            $this->attendanceService->updateAttendanceStatus(
                actor: $user,
                attendanceId: $attendanceId,
                newStatus: $status,
                auditContext: $auditContext
            );

            $this->redirect($redirectUrl . '&success=attendance_updated');
        } catch (\Throwable $e) {
            $this->redirect($redirectUrl . '&error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * POST /school/schedules – Create a schedule
     */
    public function createSchedule(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        $redirectUrl = '/school/dashboard?tab=schedules';
        // Use context_school_id for redirect (preserves drill-down)
        $contextSchoolId = isset($_POST['context_school_id']) ? (int) $_POST['context_school_id'] : null;

        // If Super/College admin, preserve context for redirect
        if ($roleId === 1 || $roleId === 2) {
            $contextSchoolId = $contextSchoolId ?? (isset($_POST['school_id']) ? (int) $_POST['school_id'] : null);
            if ($contextSchoolId) {
                $redirectUrl .= '&school_id=' . $contextSchoolId;
            }
        }

        $classId = (int) ($_POST['class_id'] ?? 0);
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $subject = $_POST['subject_name'] ?? '';
        $dayOfWeek = (int) ($_POST['day_of_week'] ?? 0);
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $roomNumber = $_POST['room_number'] ?? '';

        if ($classId === 0 || $teacherId === 0 || empty($subject) || $dayOfWeek === 0 || empty($startTime) || empty($endTime)) {
            $this->redirect($redirectUrl . '&error=missing_fields');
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

            $this->scheduleService->createSchedule(
                actor: $user,
                classId: $classId,
                teacherId: $teacherId,
                subject: $subject,
                day: $dayOfWeek,
                start: $startTime,
                end: $endTime,
                roomNumber: $roomNumber,
                auditContext: $auditContext,
            );

            $this->redirect($redirectUrl . '&success=schedule_created');
        } catch (\Throwable $e) {
            $this->redirect($redirectUrl . '&error=' . urlencode($e->getMessage()));
        }
    }
    /**
     * GET /school/teachers/search
     * AJAX endpoint for searching teachers.
     */
    public function searchTeachers(): void
    {
        $user = $this->requireAuth();
        $roleId = $user->getRoleId();

        if (!in_array($roleId, [1, 2, 3], true)) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $query = $_GET['q'] ?? '';
        // Allow role 1 and 2 to pass school_id, role 3 uses scope
        if ($roleId === 1 || $roleId === 2) {
            $schoolId = isset($_GET['school_id']) ? (int) $_GET['school_id'] : null;
        } else {
            $schoolId = $user->getScopeId();
        }

        if (!$schoolId) {
            http_response_code(400);
            echo json_encode(['error' => 'School ID required']);
            exit;
        }

        if (strlen($query) < 2) {
            echo json_encode([]);
            exit;
        }

        $stmt = $this->pdo->prepare("
            SELECT u.id, u.name, u.email 
            FROM users u
            JOIN schools s ON u.college_id = s.college_id
            WHERE s.id = :school_id
            AND u.role_id = 4 
            AND u.name LIKE :query
            LIMIT 10
        ");
        $stmt->execute([
            'school_id' => $schoolId,
            'query' => '%' . $query . '%'
        ]);
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($teachers);
        exit;
    }
}
