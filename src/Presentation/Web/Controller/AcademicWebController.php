<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Audit\AuditContext;
use App\Application\Service\AcademicService;
use App\Application\Service\ScheduleService;
use App\Application\Auth\SessionAuthService;
use App\Domain\Academic\AcademicRepositoryInterface;
use App\Domain\Schedule\ScheduleRepositoryInterface;
use App\Domain\User\UserRepositoryInterface;
use PDO;

/**
 * Web controller for academic management (classes and schedules).
 */
final class AcademicWebController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly AcademicService $academicService,
        private readonly ScheduleService $scheduleService,
        private readonly AcademicRepositoryInterface $academicRepository,
        private readonly ScheduleRepositoryInterface $scheduleRepository,
        private readonly UserRepositoryInterface $userRepository,
        private readonly PDO $pdo,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * List all classes grouped by school (GET /admin/classes)
     */
    public function listClasses(): void
    {
        $user = $this->requireAuth();
        
        // Only Super Admin and School Admin can access
        if ($user->getRoleId() !== 1 && $user->getRoleId() !== 3) {
            $this->redirect('/dashboard');
            return;
        }

        // Fetch all schools with their classes
        $schools = $this->fetchSchoolsWithClasses();

        $this->render('admin/classes', [
            'user' => $user,
            'schools' => $schools,
        ]);
    }

    /**
     * Create a new class (POST /admin/classes)
     */
    public function createClass(): void
    {
        $user = $this->requireAuth();
        
        if ($user->getRoleId() !== 1 && $user->getRoleId() !== 3) {
            $this->redirect('/dashboard');
            return;
        }

        $schoolId = (int)($_POST['school_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $academicYear = trim($_POST['academic_year'] ?? '');

        if (empty($schoolId) || empty($name) || empty($academicYear)) {
            $this->redirect('/admin/classes?error=missing_fields');
            return;
        }

        try {
            $auditContext = $this->createAuditContext($user);
            $this->academicService->createClass($user, $schoolId, $name, $academicYear, $auditContext);
            $this->redirect('/admin/classes?success=class_created');
        } catch (\Throwable $e) {
            error_log("Create class error: " . $e->getMessage());
            $this->redirect('/admin/classes?error=create_failed');
        }
    }

    /**
     * List schedules for a class (GET /admin/schedules?classId=X)
     */
    public function listSchedules(): void
    {
        $user = $this->requireAuth();
        
        if ($user->getRoleId() !== 1 && $user->getRoleId() !== 3) {
            $this->redirect('/dashboard');
            return;
        }

        $classId = isset($_GET['classId']) ? (int)$_GET['classId'] : 0;
        
        if ($classId === 0) {
            $this->redirect('/admin/classes?error=no_class');
            return;
        }

        $class = $this->academicRepository->findClassById($classId);
        if (!$class) {
            $this->redirect('/admin/classes?error=class_not_found');
            return;
        }

        $schedules = $this->fetchSchedulesByClass($classId);
        $teachers = $this->fetchTeachers();

        $this->render('admin/schedules', [
            'user' => $user,
            'class' => $class,
            'schedules' => $schedules,
            'teachers' => $teachers,
        ]);
    }

    /**
     * Create a new schedule (POST /admin/schedules)
     */
    public function createSchedule(): void
    {
        $user = $this->requireAuth();
        
        if ($user->getRoleId() !== 1 && $user->getRoleId() !== 3) {
            $this->redirect('/dashboard');
            return;
        }

        $classId = (int)($_POST['class_id'] ?? 0);
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $subject = trim($_POST['subject'] ?? '');
        $day = (int)($_POST['day'] ?? 0);
        $start = trim($_POST['start'] ?? '');
        $end = trim($_POST['end'] ?? '');

        if (empty($classId) || empty($teacherId) || empty($subject) || $day < 1 || $day > 7 || empty($start) || empty($end)) {
            $this->redirect("/admin/schedules?classId={$classId}&error=missing_fields");
            return;
        }

        try {
            $auditContext = $this->createAuditContext($user);
            $this->scheduleService->createSchedule($user, $classId, $teacherId, $subject, $day, $start, $end, $auditContext);
            $this->redirect("/admin/schedules?classId={$classId}&success=schedule_created");
        } catch (\Throwable $e) {
            error_log("Create schedule error: " . $e->getMessage());
            $this->redirect("/admin/schedules?classId={$classId}&error=create_failed");
        }
    }

    /**
     * Fetch schools with their classes.
     * 
     * @return array<int, array{id: int, name: string, classes: array}>
     */
    private function fetchSchoolsWithClasses(): array
    {
        // Fetch all schools
        $stmt = $this->pdo->query("
            SELECT s.id, s.name, s.college_id, c.name as college_name, camp.name as campus_name
            FROM schools s
            LEFT JOIN colleges c ON s.college_id = c.id
            LEFT JOIN campuses camp ON c.campus_id = camp.id
            ORDER BY camp.name, c.name, s.name
        ");
        $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch classes for each school
        foreach ($schools as &$school) {
            $stmt = $this->pdo->prepare("
                SELECT id, name, academic_year, created_at
                FROM classes
                WHERE school_id = :school_id
                ORDER BY academic_year DESC, name
            ");
            $stmt->execute(['school_id' => $school['id']]);
            $school['classes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $schools;
    }

    /**
     * Fetch schedules for a class.
     * 
     * @return array<int, array>
     */
    private function fetchSchedulesByClass(int $classId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT s.id, s.subject_name, s.day_of_week, s.start_time, s.end_time, s.teacher_id,
                   u.email as teacher_email
            FROM schedules s
            LEFT JOIN users u ON s.teacher_id = u.id
            WHERE s.class_id = :class_id
            ORDER BY s.day_of_week, s.start_time
        ");
        $stmt->execute(['class_id' => $classId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch all teachers (users with role_id = 4).
     * 
     * @return array<int, array>
     */
    private function fetchTeachers(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, email, name
            FROM users
            WHERE role_id = 4 AND status = 'ACTIVE'
            ORDER BY name, email
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create audit context for web requests.
     */
    private function createAuditContext($user): AuditContext
    {
        return new AuditContext(
            actorUserId: $user->getId(),
            roleId: $user->getRoleId(),
            correlationId: uniqid('web_', true),
            ipAddress: $_SERVER['REMOTE_ADDR'] ?? null,
            userAgent: $_SERVER['HTTP_USER_AGENT'] ?? null,
            timestamp: new \DateTimeImmutable(),
        );
    }
}

