<?php

declare(strict_types=1);

/**
 * Entry point for the Attendance System (Web + API).
 *
 * Bootstraps the application: env, error handling, DB, DI wiring, routing.
 * Handles both web (HTML) and API (JSON) routes.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Application\Auth\SessionAuthService;
use App\Application\Service\AuditLogger;
use App\Application\Service\AuthService;
use App\Application\Service\OrganizationService;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Persistence\SqlAuditRepository;
use App\Infrastructure\Persistence\SqlUserRepository;
use App\Presentation\Controller\AuthController;
use App\Presentation\Controller\BaseController;
use App\Presentation\Controller\OrganizationController;
use App\Presentation\Error\ExceptionMapper;
use App\Presentation\Error\GlobalExceptionHandler;
use App\Presentation\Routing\Router;
use App\Presentation\Validation\RequestValidator;
use App\Presentation\Web\Controller\AcademicWebController;
use App\Presentation\Web\Controller\CollegeAdminController;
use App\Presentation\Web\Controller\DashboardController;
use App\Presentation\Web\Controller\LoginController;
use App\Presentation\Web\Controller\SchoolAdminController;
use App\Presentation\Web\Controller\TeacherWebController;
use Dotenv\Dotenv;

// ──────────────────────────────────────────────
// 1. Environment
// ──────────────────────────────────────────────
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

if (($_ENV['APP_ENV'] ?? 'local') === 'production') {
    error_reporting(0);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// ──────────────────────────────────────────────
// 2. Global Exception Handler (register EARLY)
// ──────────────────────────────────────────────
$exceptionMapper = new ExceptionMapper();
$handler = new GlobalExceptionHandler($exceptionMapper, null);
$handler->register();

// ──────────────────────────────────────────────
// 3. Database Connection
// ──────────────────────────────────────────────
try {
    $pdo = DatabaseConnection::getInstance();
} catch (Throwable $e) {
    error_log("CRASH DETECTED (DB): " . $e->getMessage());
    error_log($e->getTraceAsString());
    http_response_code(503);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'error' => [
            'code' => 'SERVICE_UNAVAILABLE',
            'message' => 'Database connection failed.',
        ],
    ]);
    exit;
}

// ──────────────────────────────────────────────
// 4. Repository Bindings (Manual DI)
// ──────────────────────────────────────────────
$userRepository = new SqlUserRepository($pdo);
$auditRepository = new SqlAuditRepository($pdo);

// ──────────────────────────────────────────────
// 5. Application Services
// ──────────────────────────────────────────────
$auditLogger = new AuditLogger($auditRepository);
$jwtService = new JwtService();
$authService = new AuthService($userRepository, $jwtService, $auditLogger);

// Re-register handler with AuditLogger
$handler = new GlobalExceptionHandler($exceptionMapper, $auditLogger);
$handler->register();

$validator = new RequestValidator();

// ──────────────────────────────────────────────
// 6. Controllers
// ──────────────────────────────────────────────
$authController = new AuthController($userRepository, $authService, $validator);

// ──────────────────────────────────────────────
// 6b. Session Auth Service (for web routes)
// ──────────────────────────────────────────────
$sessionAuthService = new SessionAuthService($userRepository);

// ──────────────────────────────────────────────
// 7. Determine Route Type (Web vs API)
// ──────────────────────────────────────────────
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH) ?? '/';
$isApiRoute = str_starts_with($path, '/api');

// Set content type based on route type
if ($isApiRoute) {
    header('Content-Type: application/json; charset=UTF-8');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
} else {
    // Web routes - HTML content type will be set by views
    // Don't set JSON header for web routes
}

// ──────────────────────────────────────────────
// 8. Routing
// ──────────────────────────────────────────────
$router = new Router();

// Auth routes
$router->post('/api/auth/login', function () use ($authController) {
    $authController->login();
});

// ──────────────────────────────────────────────
// Authentication Middleware
// ──────────────────────────────────────────────
// Simple closure to protect routes
// Simple closure to protect routes
$authenticate = function () use ($jwtService, $userRepository, $sessionAuthService) {
    $headers = apache_request_headers();
    $authHeader = $headers['Authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    // 1. Try Bearer Token
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        try {
            $payload = $jwtService->decodeToken($matches[1]);
            $user = $userRepository->findById($payload['sub']);

            if (!$user || !$user->isActive()) {
                throw new \Exception('User not found or inactive');
            }

            BaseController::setAuthenticatedUser($user);
            return;
        } catch (\Throwable $e) {
            http_response_code(401);
            echo json_encode(['error' => ['message' => 'Unauthorized: ' . $e->getMessage()]]);
            exit;
        }
    }

    // 2. Fallback to Session Auth
    if ($sessionAuthService->isAuthenticated()) {
        $user = $sessionAuthService->getCurrentUser();
        if ($user && $user->isActive()) {
            BaseController::setAuthenticatedUser($user);
            return;
        }
    }

    // 3. Fail if neither
    http_response_code(401);
    echo json_encode(['error' => ['message' => 'Missing or invalid Authorization header']]);
    exit;
};

// ──────────────────────────────────────────────
// 8. Shared Services (used by both Web and API)
// ──────────────────────────────────────────────
$organizationRepository = new \App\Infrastructure\Persistence\SqlOrganizationRepository($pdo);
$academicRepository = new \App\Infrastructure\Persistence\SqlAcademicRepository($pdo);
$scheduleRepository = new \App\Infrastructure\Persistence\SqlScheduleRepository($pdo);
$attendanceRepository = new \App\Infrastructure\Persistence\SqlAttendanceRepository($pdo);

$dataIntegrityGuard = new \App\Application\Service\DataIntegrityGuard(
    $academicRepository,
    $attendanceRepository,
    $scheduleRepository
);

$organizationService = new OrganizationService(
    $organizationRepository,
    $userRepository,
    $auditLogger,
    $dataIntegrityGuard,
    $pdo,
);

$academicService = new \App\Application\Service\AcademicService(
    $academicRepository,
    $organizationRepository,
    $userRepository,
    $auditLogger,
    $dataIntegrityGuard,
    $pdo,
);

$scheduleService = new \App\Application\Service\ScheduleService(
    $scheduleRepository,
    $academicRepository,
    $auditLogger
);

$reportingService = new \App\Application\Service\ReportingService(
    $attendanceRepository,
    $attendanceRepository, // SqlAttendanceRepository implements TeacherAttendanceRepositoryInterface
    $organizationRepository,
    $academicRepository,
    $scheduleRepository,
    $auditLogger
);

$policyRepository = new \App\Infrastructure\Persistence\SqlPolicyRepository($pdo);
// SqlAttendanceRepository implements TeacherAttendanceRepositoryInterface but NOT AttendanceSessionRepositoryInterface?
// SqlAttendanceRepository.php has SqlAttendanceSessionRepository CLASS inside it? 
// If so, I need to instantiate it.
// If it's a separate class in same file, standard autoloader WON'T find it if file name doesn't match.
// I must require it or trust it's loaded.
// But SqlAttendanceRepository IS loaded. So the file is included. So the class SHOULD be available.
$attendanceSessionRepository = new \App\Infrastructure\Persistence\SqlAttendanceSessionRepository($pdo);
$teacherAttendanceEvaluator = new \App\Application\Service\TeacherAttendanceEvaluator();

$attendanceSessionService = new \App\Application\Service\AttendanceSessionService(
    $attendanceSessionRepository,
    $scheduleRepository,
    $auditLogger
);

$teacherAttendanceService = new \App\Application\Service\TeacherAttendanceService(
    $attendanceRepository,
    $attendanceSessionRepository,
    $scheduleRepository,
    $academicRepository,
    $policyRepository,
    $teacherAttendanceEvaluator,
    $attendanceSessionService,
    $auditLogger
);

// ──────────────────────────────────────────────
// 9. Web Routes (HTML responses)
// ──────────────────────────────────────────────

// ── Login / Logout ──
$loginController = new LoginController($sessionAuthService, $userRepository);

$router->get('/login', function () use ($loginController) {
    $loginController->show();
});

$router->post('/login', function () use ($loginController) {
    $loginController->handleLogin();
});

$router->get('/logout', function () use ($loginController) {
    $loginController->logout();
});

// ── Password Setup (Force Change) ──
$passwordSetupController = new \App\Presentation\Web\Controller\PasswordSetupController($sessionAuthService, $userRepository);

$router->get('/auth/setup-password', function () use ($passwordSetupController) {
    $passwordSetupController->show();
});

$router->post('/auth/setup-password', function () use ($passwordSetupController) {
    $passwordSetupController->handleSetup();
});

// ── Profile Management ──
$profileController = new \App\Presentation\Web\Controller\ProfileController($sessionAuthService, $userRepository);

$router->get('/profile/change-password', function () use ($profileController) {
    $profileController->showChangePassword();
});

$router->post('/profile/change-password', function () use ($profileController) {
    $profileController->handleChangePassword();
});

// ── Super Admin: Colleges ──
$dashboardController = new DashboardController($sessionAuthService, $organizationService);

$router->get('/admin/colleges', function () use ($dashboardController) {
    $dashboardController->index();
});

$router->post('/admin/colleges', function () use ($dashboardController) {
    $dashboardController->createCollege();
});

// ── Reports (Hierarchical) ──
$reportsController = new \App\Presentation\Web\Controller\ReportsController(
    $sessionAuthService,
    $reportingService,
    $organizationService
);

$router->get('/admin/reports', function () use ($reportsController) {
    $reportsController->index();
});

// ── College Admin: Schools ──
$collegeAdminController = new \App\Presentation\Web\Controller\CollegeAdminController(
    $sessionAuthService,
    $organizationService,
    $academicService
);

$router->get('/college/dashboard', function () use ($collegeAdminController) {
    $collegeAdminController->index();
});

$router->post('/college/schools', function () use ($collegeAdminController) {
    $collegeAdminController->createSchool();
});

// Redirect accidental GET requests to dashboard
$router->get('/college/schools', function () use ($collegeAdminController) {
    if (isset($_GET['college_id']) && $_GET['college_id']) {
        header('Location: /admin/colleges');
    } else {
        header('Location: /college/dashboard');
    }
    exit;
});

// ── School Admin: Classes / Teachers / Schedules ──
$schoolAdminController = new SchoolAdminController(
    $sessionAuthService,
    $academicService,
    $scheduleService,
    $teacherAttendanceService,
    $pdo,
);

$router->get('/school/dashboard', function () use ($schoolAdminController) {
    $schoolAdminController->index();
});

$router->post('/school/classes', function () use ($schoolAdminController) {
    $schoolAdminController->createClass();
});

// $router->post('/school/teachers', ...); // REMOVED: Managed by College Admin
// Replaced by:
// $router->post('/college/teachers', ...); 

$router->post('/school/schedules', function () use ($schoolAdminController) {
    $schoolAdminController->createSchedule();
});

$router->post('/college/teachers', function () use ($collegeAdminController) {
    $collegeAdminController->createTeacher();
});

$router->post('/school/attendance/update', function () use ($schoolAdminController) {
    $schoolAdminController->updateAttendance();
});

$router->get('/school/teachers/search', function () use ($schoolAdminController) {
    $schoolAdminController->searchTeachers();
});

// ── Class Rep: Attendance ──
$repDashboardController = new \App\Presentation\Web\Controller\RepDashboardController($sessionAuthService, $pdo);

$router->get('/rep/dashboard', function () use ($repDashboardController) {
    $repDashboardController->index();
});

$router->post('/rep/mark-attendance', function () use ($repDashboardController) {
    $repDashboardController->markAttendance();
});

// ── Root redirect ──
// ── Public Viewer ──
$publicController = new \App\Presentation\Web\Controller\PublicController(
    $sessionAuthService,
    $organizationService,
    $scheduleService,
    $pdo
);

$router->get('/', function () use ($publicController) {
    $publicController->scheduleViewer();
});

$router->get('/api/public/schedule', function () use ($publicController) {
    $publicController->getScheduleData();
});

$router->get('/api/public/schools', function () use ($publicController) {
    $publicController->getSchools();
});

$router->get('/api/public/classes', function () use ($publicController) {
    $publicController->getClasses();
});

$router->get('/api/public/teacher/{id}', function ($id) use ($publicController) {
    $publicController->getTeacherDetails((int) $id);
});

// ── Dashboard redirect (legacy) ──
$router->get('/dashboard', function () use ($sessionAuthService) {
    $user = $sessionAuthService->getCurrentUser();
    if ($user) {
        header('Location: ' . $sessionAuthService->getDashboardUrl($user->getRoleId()));
    } else {
        header('Location: /login');
    }
    exit;
});

// ──────────────────────────────────────────────
// 10. API Routes (JSON responses)
// ──────────────────────────────────────────────
$router->get('/api/health', function () use ($pdo) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'ok',
        'database' => 'connected',
        'timestamp' => date('c'),
    ]);
});

// ──────────────────────────────────────────────
// 11. Dispatch Request
// ──────────────────────────────────────────────
$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $path
);
