<?php
/**
 * Quick test script for login endpoint.
 * Run: docker exec attendance_app php bin/test_login.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Persistence\SqlUserRepository;
use App\Infrastructure\Auth\JwtService;
use App\Application\Service\AuditLogger;
use App\Application\Service\AuthService;
use App\Infrastructure\Persistence\SqlAuditRepository;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

echo "=== Login Test ===\n\n";

$pdo = DatabaseConnection::getInstance();
echo "[OK] Database connected.\n";

$userRepo = new SqlUserRepository($pdo);
$auditRepo = new SqlAuditRepository($pdo);
$auditLogger = new AuditLogger($auditRepo);
$jwtService = new JwtService();
$authService = new AuthService($userRepo, $jwtService, $auditLogger);

echo "[OK] Services initialized.\n\n";

try {
    $result = $authService->login('admin@attendance.com', 'admin123');
    echo "[OK] Login successful!\n";
    echo "  Token: " . substr($result['token'], 0, 50) . "...\n";
    echo "  Expires in: {$result['expires_in']}s\n";
    echo "  User ID: {$result['user']['id']}\n";
    echo "  Role ID: {$result['user']['role_id']}\n";
} catch (Throwable $e) {
    echo "[FAIL] Login failed: " . $e->getMessage() . "\n";
    echo "  " . $e->getTraceAsString() . "\n";
}
