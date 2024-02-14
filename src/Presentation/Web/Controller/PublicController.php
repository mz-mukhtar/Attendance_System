<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Application\Service\OrganizationService;
use App\Application\Service\ScheduleService;
use PDO;

/**
 * Public Controller: Handles public schedule viewer and API endpoints.
 */
final class PublicController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly OrganizationService $organizationService,
        private readonly ScheduleService $scheduleService,
        private readonly PDO $pdo,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * GET / - Public Schedule Viewer
     */
    public function scheduleViewer(): void
    {
        // Get list of colleges for the initial dropdown
        $colleges = $this->organizationService->getAllColleges();

        // Render the view (we don't check for auth here)
        // We bypass BaseWebController::render because we don't necessarily want the admin layout?
        // Actually, the request says "The UI: Create the cascading dropdowns... styled like the PDF example."
        // We probably want a separate layout or just a full page view.
        // For now, let's use a specific public view file.

        // We can reuse the main layout but pass null user to hide nav if designed that way.
        // BaseWebController::render extracts user from data.

        $this->render('public/schedule', [
            'colleges' => $colleges,
            'user' => null, // No user logged in
            'pageTitle' => 'Public Schedule Viewer',
        ]);
    }

    /**
     * GET /api/public/schedule
     * Query params: college_id, school_id, year_level, day_of_week
     */
    public function getScheduleData(): void
    {
        $criteria = [];
        if (!empty($_GET['college_id']))
            $criteria['college_id'] = (int) $_GET['college_id'];
        if (!empty($_GET['school_id']))
            $criteria['school_id'] = (int) $_GET['school_id'];
        if (!empty($_GET['year_level']))
            $criteria['year_level'] = (int) $_GET['year_level'];

        // Get all schedules matching criteria
        $schedules = $this->scheduleService->searchSchedules($criteria);

        // Format for JSON response
        // We need to fetch additional details like room number, course code (new fields), and teacher name.
        // The Schedule entity has some of these but not teacher name directly.
        // To be efficient, we might want to join in the Repository, but currently Schedule entity is simple.

        // Ideally we'd use a DTO or a specialized query.
        // For MVP, we can iterate or better, update repository to fetch joined data?
        // SqlScheduleRepository::search already joins classes/schools/colleges but returns Schedule objects.
        // Schedule objects have teacherId.

        // Let's stick to the current architecture: Return Schedule objects + enrich them?
        // Or just return what we have and let frontend fetch teacher names? No, too many requests.

        // Better: Use a raw query here or a specialized service method "getEnrichedSchedules".
        // Since this is a specific API endpoint, I'll use PDO directly for performance and simpler data structure.

        $sql = "
            SELECT 
                s.id,
                s.day_of_week,
                s.start_time,
                s.end_time,
                s.subject_name,
                s.course_code,
                s.room_number,
                c.name as class_name,
                c.year_level,
                u.id as teacher_id,
                u.name as teacher_name,
                u.title as teacher_title,
                ats.status as session_status,
                ta.system_status as teacher_attendance_status,
                ta.arrival_timestamp
            FROM schedules s
            JOIN classes c ON s.class_id = c.id
            JOIN schools sch ON c.school_id = sch.id
            JOIN users u ON s.teacher_id = u.id
            LEFT JOIN attendance_sessions ats ON s.id = ats.schedule_id AND ats.date = CURRENT_DATE
            LEFT JOIN teacher_attendance ta ON ats.id = ta.session_id
            WHERE 1=1
        ";

        $params = [];
        if (!empty($criteria['college_id'])) {
            $sql .= " AND sch.college_id = :college_id";
            $params['college_id'] = $criteria['college_id'];
        }
        if (!empty($criteria['school_id'])) {
            $sql .= " AND c.school_id = :school_id";
            $params['school_id'] = $criteria['school_id'];
        }
        if (!empty($criteria['year_level'])) {
            $sql .= " AND c.year_level = :year_level";
            $params['year_level'] = $criteria['year_level'];
        }

        $sql .= " ORDER BY s.day_of_week, s.start_time";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode(['data' => $data]);
        exit;
    }

    /**
     * GET /api/public/schools
     * Query param: college_id
     */
    public function getSchools(): void
    {
        $collegeId = isset($_GET['college_id']) ? (int) $_GET['college_id'] : 0;

        if ($collegeId <= 0) {
            echo json_encode([]);
            exit;
        }

        $stmt = $this->pdo->prepare("SELECT id, name FROM schools WHERE college_id = :id ORDER BY name");
        $stmt->execute(['id' => $collegeId]);
        $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($schools);
        exit;
    }

    /**
     * GET /api/public/classes
     * Query param: school_id, year_level (optional)
     */
    public function getClasses(): void
    {
        $schoolId = isset($_GET['school_id']) ? (int) $_GET['school_id'] : 0;
        $yearLevel = isset($_GET['year_level']) ? (int) $_GET['year_level'] : 0;

        if ($schoolId <= 0) {
            echo json_encode([]);
            exit;
        }

        $sql = "SELECT id, name, year_level FROM classes WHERE school_id = :id";
        $params = ['id' => $schoolId];

        if ($yearLevel > 0) {
            $sql .= " AND year_level = :year_level";
            $params['year_level'] = $yearLevel;
        }

        $sql .= " ORDER BY year_level, name";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($classes);
        exit;
    }

    /**
     * GET /api/public/teacher/{id}
     */
    public function getTeacherDetails(int $id): void
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                u.name, 
                u.email, 
                u.title, 
                u.office_number, 
                u.office_building,
                sch.name as school_name,
                co.name as college_name
            FROM users u
            LEFT JOIN schools sch ON u.school_id = sch.id
            LEFT JOIN colleges co ON sch.college_id = co.id
            WHERE u.id = :id AND u.role_id = 4
        ");
        $stmt->execute(['id' => $id]);
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$teacher) {
            http_response_code(404);
            echo json_encode(['error' => 'Teacher not found']);
            exit;
        }

        header('Content-Type: application/json');
        echo json_encode($teacher);
        exit;
    }

    // Rewrite render to avoid session dependency if needed, but BaseWebController has it optional?
    // BaseWebController ctor requires SessionAuthService.
    // We didn't pass it in __construct above, oops.
    // We need to fix __construct.
}
