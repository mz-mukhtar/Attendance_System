<?php

declare(strict_types=1);

/**
 * Bootstrap script to create the initial Super Admin user.
 *
 * Run inside Docker:
 *   docker exec attendance_app php bin/bootstrap_admin.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Infrastructure\Database\DatabaseConnection;
use Dotenv\Dotenv;

// Load environment
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$pdo = DatabaseConnection::getInstance();

$email = 'admin@attendance.com';
$password = 'admin123';
$name = 'System Administrator';
$roleId = 1; // SUPER_ADMIN
$status = 'ACTIVE';

// Check if user already exists
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
$stmt->execute(['email' => $email]);
$existing = $stmt->fetch();

if ($existing) {
    // Update password in case it changed
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash, status = :status WHERE email = :email');
    $stmt->execute(['hash' => $hash, 'status' => $status, 'email' => $email]);
    echo "Super Admin updated successfully.\n";
    echo "  Email:    {$email}\n";
    echo "  Password: {$password}\n";
    exit(0);
}

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, role_id, status)
     VALUES (:name, :email, :hash, :role_id, :status)'
);
$stmt->execute([
    'name' => $name,
    'email' => $email,
    'hash' => $hash,
    'role_id' => $roleId,
    'status' => $status,
]);

echo "Super Admin created successfully.\n";
echo "  Email:    {$email}\n";
echo "  Password: {$password}\n";
