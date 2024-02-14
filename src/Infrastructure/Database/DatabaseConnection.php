<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Singleton database connection using PDO.
 *
 * Reads connection parameters from environment variables.
 */
final class DatabaseConnection
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$instance = self::createConnection();
        }

        return self::$instance;
    }

    private static function createConnection(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $dbName = $_ENV['DB_DATABASE'] ?? 'attendance_db';
        $user = $_ENV['DB_USERNAME'] ?? 'root';
        $password = $_ENV['DB_PASSWORD'] ?? '';
        $charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';

        // Build DSN - if port is specified, include it
        $dsn = "mysql:host={$host}";
        if ($port !== '3306') {
            $dsn .= ";port={$port}";
        }
        $dsn .= ";dbname={$dbName};charset={$charset}";

        try {
            $pdo = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset}",
            ]);

            return $pdo;
        } catch (PDOException $e) {
            error_log("DATABASE CONNECTION FAILED: " . $e->getMessage());
            throw new RuntimeException("Failed to connect to database: " . $e->getMessage(), 0, $e);
        }
    }
}
