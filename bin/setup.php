<?php
/**
 * Customer & Sales Management System (CSMS)
 * Command Line Interface (CLI) Setup & Admin Provisioning Tool
 *
 * Usage:
 *   php bin/setup.php [--seed] [--name="Admin Name"] [--email="admin@example.com"] [--pass="secret"]
 */

if (php_sapi_name() !== 'cli') {
    die("This script can only be run from the command line.\n");
}

require_once dirname(__DIR__) . '/config/constants.php';

echo "====================================================\n";
echo "  SalesPulse — CLI Database Setup & Admin Tool\n";
echo "====================================================\n\n";

$options = getopt('', ['seed', 'name:', 'email:', 'pass:', 'force']);

$config = require CONFIG_PATH . '/database.php';

$dbHost = $config['host'];
$dbPort = $config['port'];
$dbName = $config['database'];
$dbUser = $config['username'];
$dbPass = $config['password'];

$adminName = $options['name'] ?? 'System Administrator';
$adminEmail = $options['email'] ?? 'admin@example.com';
$adminPass = $options['pass'] ?? 'Admin@123456';
$seedDemo = isset($options['seed']);

echo "[1/4] Connecting to MySQL server at {$dbHost}:{$dbPort}...\n";

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    echo "[2/4] Ensuring database `{$dbName}` exists...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");

    echo "[3/4] Running schema.sql migrations...\n";
    $schemaFile = ROOT_PATH . '/database/schema.sql';
    if (!file_exists($schemaFile)) {
        die("Error: schema.sql not found at {$schemaFile}\n");
    }
    $schemaSql = file_get_contents($schemaFile);
    $pdo->exec($schemaSql);

    echo "[4/4] Configuring Administrator Account ({$adminEmail})...\n";
    $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, role, is_active, created_at)
        VALUES (:name, :email, :hash, 'admin', 1, NOW())
        ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash), is_active = 1
    ");
    $stmt->execute([
        ':name'  => $adminName,
        ':email' => $adminEmail,
        ':hash'  => $passwordHash
    ]);

    if ($seedDemo) {
        echo "--> Seeding realistic development data...\n";
        $seedFile = ROOT_PATH . '/database/seed.sql';
        if (file_exists($seedFile)) {
            $seedSql = file_get_contents($seedFile);
            $pdo->exec($seedSql);
            // Re-apply admin credentials
            $stmt->execute([
                ':name'  => $adminName,
                ':email' => $adminEmail,
                ':hash'  => $passwordHash
            ]);
            echo "--> Demo customers and transactions seeded.\n";
        }
    }

    // Write installation lock
    file_put_contents(STORAGE_PATH . '/installed.lock', "CLI Installed on " . date('Y-m-d H:i:s') . "\n");

    echo "\nSUCCESS! System initialized cleanly.\n";
    echo "----------------------------------------------------\n";
    echo "Login URL: http://localhost:8000/login.php\n";
    echo "Email:     {$adminEmail}\n";
    echo "Password:  {$adminPass}\n";
    echo "----------------------------------------------------\n\n";

} catch (Exception $e) {
    echo "Setup Error: " . $e->getMessage() . "\n";
    exit(1);
}
