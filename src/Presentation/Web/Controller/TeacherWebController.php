<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Audit\AuditContext;
use App\Application\Service\StudentAttendanceService;
use App\Application\Auth\SessionAuthService;
use App\Domain\Schedule\ScheduleRepositoryInterface;
use App\Domain\Academic\AcademicRepositoryInterface;
use PDO;

/**
 * Web controller for teacher dashboard and attendance management.
 */
final class TeacherWebController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly StudentAttendanceService $attendanceService,
        private readonly ScheduleRepositoryInterface $scheduleRepository,
        private readonly AcademicRepositoryInterface $academicRepository,
        private readonly PDO $pdo,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * Show teacher dashboard with schedules (GET /teacher/dashboard)
     */
    public function dashboard(): void
    {
        $user = $this->requireAuth();
        
        // Only Teachers can access
        if ($user->getRoleId() !== 4) {
            $this->redirect('/dashboard');
            return;
        }

        $schedules = $this->fetchTeacherSchedules($user->getId());

        $this->render('teacher/dashboard', [
            'user' => $user,
            'schedules' => $schedules,
        ]);
    }

    /**
     * Show attendance sheet for a schedule (GET /teacher/attendance?scheduleId=X&date=Y-m-d)
     */
    public function attendanceSheet(): void
    {
        $user = $this->requireAuth();
        
        if ($user->getRoleId() !== 4) {
            $this->redirect('/dashboard');
            return;
        }

        $scheduleId = isset($_GET['scheduleId']) ? (int)$_GET['scheduleId'] : 0;
        $date = $_GET['date'] ?? date('Y-m-d');

        if ($scheduleId === 0) {
            $this->redirect('/teacher/dashboard?error=no_schedule');
            return;
        }

        // Verify schedule belongs to this teacher
        $schedule = $this->scheduleRepository->findById($scheduleId);
        if (!$schedule || $schedule->teacherId !== $user->getId()) {
            $this->redirect('/teacher/dashboard?error=unauthorized');
            return;
        }

        // Fetch class and students
        $class = $this->academicRepository->findClassById($schedule->classId);
        if (!$class) {
            $this->redirect('/teacher/dashboard?error=class_not_found');
            return;
        }

        $students = $this->fetchStudentsBySchool($class->schoolId);

        $this->render('teacher/attendance_sheet', [
            'user' => $user,
            'schedule' => $schedule,
            'class' => $class,
            'students' => $students,
            'date' => $date,
        ]);
    }

    /**
     * Submit student attendance (POST /teacher/attendance)
     */
    public function submitAttendance(): void
    {
        $user = $this->requireAuth();
        
        if ($user->getRoleId() !== 4) {
            $this->redirect('/dashboard');
            return;
        }

        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        $date = $_POST['date'] ?? date('Y-m-d');
        $attendanceData = $_POST['attendance'] ?? [];

        if ($scheduleId === 0 || empty($attendanceData)) {
            $this->redirect("/teacher/attendance?scheduleId={$scheduleId}&date={$date}&error=missing_data");
            return;
        }

        // Verify schedule belongs to this teacher
        $schedule = $this->scheduleRepository->findById($scheduleId);
        if (!$schedule || $schedule->teacherId !== $user->getId()) {
            $this->redirect('/teacher/dashboard?error=unauthorized');
            return;
        }

        // Format attendance data
        $formattedData = [];
        foreach ($attendanceData as $studentId => $status) {
            $formattedData[] = [
                'student_id' => (int)$studentId,
                'status' => strtoupper($status),
            ];
        }

        try {
            $auditContext = $this->createAuditContext($user);
            $this->attendanceService->markAttendance($user, $scheduleId, $date, $formattedData, $auditContext);
            $this->redirect("/teacher/dashboard?success=attendance_saved");
        } catch (\Throwable $e) {
            error_log("Submit attendance error: " . $e->getMessage());
            $this->redirect("/teacher/attendance?scheduleId={$scheduleId}&date={$date}&error=save_failed");
        }
    }

    /**
     * Fetch schedules for a teacher.
     * 
     * @return array<int, array>
     */
    private function fetchTeacherSchedules(int $teacherId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT s.id, s.subject_name, s.day_of_week, s.start_time, s.end_time, s.class_id,
                   c.name as class_name, c.academic_year
            FROM schedules s
            LEFT JOIN classes c ON s.class_id = c.id
            WHERE s.teacher_id = :teacher_id
            ORDER BY s.day_of_week, s.start_time
        ");
        $stmt->execute(['teacher_id' => $teacherId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch students for a school (simplified - in real app, would link to class enrollment).
     * 
     * @return array<int, array>
     */
    private function fetchStudentsBySchool(int $schoolId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, email, name
            FROM users
            WHERE role_id = 6 AND status = 'ACTIVE' AND school_id = :school_id
            ORDER BY name, email
        ");
        $stmt->execute(['school_id' => $schoolId]);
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

