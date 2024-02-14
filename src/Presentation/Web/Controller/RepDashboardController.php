<?php

declare(strict_types=1);

namespace App\Presentation\Web\Controller;

use App\Application\Auth\SessionAuthService;
use App\Domain\Attendance\AttendanceSession;
use App\Domain\Attendance\AttendanceSessionStatus;
use App\Domain\Attendance\TeacherAttendance;
use App\Domain\Attendance\TeacherAttendanceStatus;
use DateTimeImmutable;
use PDO;

/**
 * Class Rep: View today's schedules and mark teacher attendance.
 */
final class RepDashboardController extends BaseWebController
{
    public function __construct(
        SessionAuthService $sessionAuth,
        private readonly PDO $pdo,
    ) {
        parent::__construct($sessionAuth);
    }

    /**
     * GET /rep/dashboard – Show today's schedules for the rep's class
     */
    public function index(): void
    {
        $user = $this->requireAuth();

        if ($user->getRoleId() !== 5) {
            $this->redirect($this->sessionAuth->getDashboardUrl($user->getRoleId()));
            return;
        }

        $classId = $user->getAssignedClassId();
        $todayDow = (int) date('N'); // 1=Mon, 7=Sun
        $todayDate = date('Y-m-d');
        $success = $_GET['success'] ?? null;
        $error = $_GET['error'] ?? null;

        $schedules = [];
        if ($classId) {
            $stmt = $this->pdo->prepare("
                SELECT s.*, u.name as teacher_name, u.email as teacher_email,
                       c.name as class_name, c.year_level
                FROM schedules s
                JOIN users u ON s.teacher_id = u.id
                JOIN classes c ON s.class_id = c.id
                WHERE s.class_id = :class_id AND s.day_of_week = :dow
                ORDER BY s.start_time
            ");
            $stmt->execute([
                'class_id' => $classId,
                'dow' => $todayDow,
            ]);
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Check which schedules already have attendance marked today
            foreach ($schedules as &$schedule) {
                $stmt2 = $this->pdo->prepare("
                    SELECT ta.system_status 
                    FROM teacher_attendance ta
                    JOIN attendance_sessions ats ON ta.session_id = ats.id
                    WHERE ats.schedule_id = :schedule_id AND ats.date = :today
                ");
                $stmt2->execute([
                    'schedule_id' => $schedule['id'],
                    'today' => $todayDate,
                ]);
                $result = $stmt2->fetch(PDO::FETCH_ASSOC);
                $schedule['attendance_status'] = $result ? $result['system_status'] : null;
            }
            unset($schedule);
        }

        $this->render('rep/dashboard', [
            'user' => $user,
            'schedules' => $schedules,
            'todayDate' => $todayDate,
            'success' => $success,
            'error' => $error,
            'pageTitle' => 'Class Rep Dashboard',
        ]);
    }

    /**
     * POST /rep/mark-attendance – Mark teacher as arrived or absent
     */
    public function markAttendance(): void
    {
        $user = $this->requireAuth();

        if ($user->getRoleId() !== 5) {
            $this->redirect('/rep/dashboard?error=unauthorized');
            return;
        }

        $scheduleId = (int) ($_POST['schedule_id'] ?? 0);
        $status = $_POST['status'] ?? ''; // ON_TIME or ABSENT
        $todayDate = date('Y-m-d');

        if ($scheduleId === 0 || !in_array($status, ['ON_TIME', 'ABSENT'], true)) {
            $this->redirect('/rep/dashboard?error=invalid_input');
            return;
        }

        try {
            // Get schedule to find teacher_id
            $stmt = $this->pdo->prepare("SELECT * FROM schedules WHERE id = :id");
            $stmt->execute(['id' => $scheduleId]);
            $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$schedule) {
                $this->redirect('/rep/dashboard?error=schedule_not_found');
                return;
            }

            // Verify schedule belongs to rep's class
            if ((int) $schedule['class_id'] !== $user->getAssignedClassId()) {
                $this->redirect('/rep/dashboard?error=unauthorized');
                return;
            }

            $this->pdo->beginTransaction();

            // Create or find attendance session for today
            $stmt = $this->pdo->prepare("
                SELECT id FROM attendance_sessions 
                WHERE schedule_id = :schedule_id AND date = :date
            ");
            $stmt->execute([
                'schedule_id' => $scheduleId,
                'date' => $todayDate,
            ]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$session) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO attendance_sessions (schedule_id, date, status, created_at)
                    VALUES (:schedule_id, :date, 'open', NOW())
                ");
                $stmt->execute([
                    'schedule_id' => $scheduleId,
                    'date' => $todayDate,
                ]);
                $sessionId = (int) $this->pdo->lastInsertId();
            } else {
                $sessionId = (int) $session['id'];
            }

            // Check if attendance already marked
            $stmt = $this->pdo->prepare("SELECT id FROM teacher_attendance WHERE session_id = :session_id");
            $stmt->execute(['session_id' => $sessionId]);
            if ($stmt->fetch()) {
                $this->pdo->commit();
                $this->redirect('/rep/dashboard?error=already_marked');
                return;
            }

            // Insert teacher attendance
            $arrivalTimestamp = ($status === 'ON_TIME') ? date('Y-m-d H:i:s') : null;
            $stmt = $this->pdo->prepare("
                INSERT INTO teacher_attendance (session_id, teacher_id, marked_by_rep_id, arrival_timestamp, system_status, is_disputed, created_at)
                VALUES (:session_id, :teacher_id, :rep_id, :arrival, :status, FALSE, NOW())
            ");
            $stmt->execute([
                'session_id' => $sessionId,
                'teacher_id' => (int) $schedule['teacher_id'],
                'rep_id' => $user->getId(),
                'arrival' => $arrivalTimestamp,
                'status' => $status,
            ]);

            $this->pdo->commit();
            $this->redirect('/rep/dashboard?success=attendance_marked');
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->redirect('/rep/dashboard?error=' . urlencode($e->getMessage()));
        }
    }
}
