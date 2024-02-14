<?php
/**
 * Debug script for cPanel deployment
 * Access this file directly: https://yourdomain.com/debug.php
 * DELETE THIS FILE AFTER DEBUGGING FOR SECURITY!
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

echo "<h1>Attendance System - Debug Information</h1>";
echo "<hr>";

// 1. PHP Version Check
echo "<h2>1. PHP Version</h2>";
echo "Version: " . PHP_VERSION . "<br>";
echo "Required: 8.2+<br>";
if (version_compare(PHP_VERSION, '8.2.0', '>=')) {
    echo "<span style='color: green;'>✓ PHP version is OK</span><br>";
} else {
    echo "<span style='color: red;'>✗ PHP version is too old. Please upgrade to 8.2+</span><br>";
}
echo "<hr>";

// 2. Required Extensions
echo "<h2>2. PHP Extensions</h2>";
$required = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'openssl'];
foreach ($required as $ext) {
    if (extension_loaded($ext)) {
        echo "<span style='color: green;'>✓ $ext</span><br>";
    } else {
        echo "<span style='color: red;'>✗ $ext is missing</span><br>";
    }
}
echo "<hr>";

// 3. File Structure Check
echo "<h2>3. File Structure</h2>";
$checks = [
    'vendor/autoload.php' => __DIR__ . '/../vendor/autoload.php',
    '.env file' => __DIR__ . '/../.env',
    'public/index.php' => __DIR__ . '/index.php',
];

foreach ($checks as $name => $path) {
    if (file_exists($path)) {
        echo "<span style='color: green;'>✓ $name exists</span><br>";
    } else {
        echo "<span style='color: red;'>✗ $name NOT FOUND at: $path</span><br>";
    }
}
echo "<hr>";

// 4. Composer Autoload Test
echo "<h2>4. Composer Autoload</h2>";
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    try {
        require_once __DIR__ . '/../vendor/autoload.php';
        echo "<span style='color: green;'>✓ Autoload loaded successfully</span><br>";
    } catch (Throwable $e) {
        echo "<span style='color: red;'>✗ Autoload failed: " . htmlspecialchars($e->getMessage()) . "</span><br>";
    }
} else {
    echo "<span style='color: red;'>✗ Run 'composer install' first!</span><br>";
}
echo "<hr>";

// 5. Environment File Check
echo "<h2>5. Environment Variables</h2>";
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    echo "<span style='color: green;'>✓ .env file exists</span><br>";
    
    // Try to load .env
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        try {
            $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
            $dotenv->load();
            echo "<span style='color: green;'>✓ .env loaded successfully</span><br>";
            
            // Check required variables (don't show values for security)
            $requiredVars = ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
            foreach ($requiredVars as $var) {
                if (isset($_ENV[$var]) && !empty($_ENV[$var])) {
                    echo "<span style='color: green;'>✓ $var is set</span><br>";
                } else {
                    echo "<span style='color: red;'>✗ $var is missing or empty</span><br>";
                }
            }
        } catch (Throwable $e) {
            echo "<span style='color: red;'>✗ Failed to load .env: " . htmlspecialchars($e->getMessage()) . "</span><br>";
        }
    }
} else {
    echo "<span style='color: red;'>✗ .env file NOT FOUND</span><br>";
    echo "Create .env file in the root directory with database credentials.<br>";
}
echo "<hr>";

// 6. Database Connection Test
echo "<h2>6. Database Connection</h2>";
if (file_exists(__DIR__ . '/../vendor/autoload.php') && file_exists($envPath)) {
    try {
        require_once __DIR__ . '/../vendor/autoload.php';
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
        $dotenv->load();
        
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $dbName = $_ENV['DB_DATABASE'] ?? '';
        $user = $_ENV['DB_USERNAME'] ?? '';
        $password = $_ENV['DB_PASSWORD'] ?? '';
        $charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';
        
        if (empty($dbName) || empty($user)) {
            echo "<span style='color: red;'>✗ Database credentials not set in .env</span><br>";
        } else {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";
            
            try {
                $pdo = new PDO($dsn, $user, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                echo "<span style='color: green;'>✓ Database connection successful!</span><br>";
                
                // Test query
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM roles");
                $result = $stmt->fetch();
                echo "<span style='color: green;'>✓ Database query successful (found {$result['count']} roles)</span><br>";
            } catch (PDOException $e) {
                echo "<span style='color: red;'>✗ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</span><br>";
                echo "<strong>Common issues:</strong><br>";
                echo "- Database name, username, or password incorrect<br>";
                echo "- Database host should be 'localhost' (not 127.0.0.1)<br>";
                echo "- Database user doesn't have permissions<br>";
                echo "- Database doesn't exist<br>";
            }
        }
    } catch (Throwable $e) {
        echo "<span style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</span><br>";
    }
} else {
    echo "<span style='color: orange;'>⚠ Skipping (autoload or .env missing)</span><br>";
}
echo "<hr>";

// 7. File Permissions
echo "<h2>7. File Permissions</h2>";
$paths = [
    'public/index.php' => __DIR__ . '/index.php',
    '.env' => __DIR__ . '/../.env',
    'vendor' => __DIR__ . '/../vendor',
];

foreach ($paths as $name => $path) {
    if (file_exists($path)) {
        $perms = substr(sprintf('%o', fileperms($path)), -4);
        $readable = is_readable($path) ? '✓' : '✗';
        $color = is_readable($path) ? 'green' : 'red';
        echo "<span style='color: $color;'>$readable $name: $perms</span><br>";
    }
}
echo "<hr>";

// 8. Error Log Location
echo "<h2>8. Error Logs</h2>";
echo "Check these locations in cPanel:<br>";
echo "- <strong>Errors</strong> section in cPanel<br>";
echo "- <strong>Error Log</strong> in cPanel File Manager<br>";
echo "- PHP Error Log: " . ini_get('error_log') . "<br>";
echo "<hr>";

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Fix any red ✗ items above</li>";
echo "<li>Check cPanel Error Logs for specific error messages</li>";
echo "<li>Verify .env file has correct database credentials</li>";
echo "<li>Run 'composer install' if vendor/autoload.php is missing</li>";
echo "<li><strong>DELETE THIS FILE (debug.php) AFTER DEBUGGING!</strong></li>";
echo "</ol>";

