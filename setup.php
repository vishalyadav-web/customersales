<?php
/**
 * Customer & Sales Management System (CSMS)
 * Interactive Web Installation & Administrator Setup Wizard
 */

// Basic error display for setup
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$lockFile = __DIR__ . '/storage/installed.lock';
if (file_exists($lockFile)) {
    die("
        <!DOCTYPE html>
        <html>
        <head><title>System Installed</title><link rel='stylesheet' href='assets/css/style.css'></head>
        <body style='display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f8fafc;font-family:sans-serif;'>
            <div style='background:white;padding:32px;border-radius:12px;border:1px solid #e2e8f0;max-width:480px;text-align:center;'>
                <h2 style='color:#0f172a;margin-bottom:8px;'>System is Already Installed</h2>
                <p style='color:#64748b;font-size:0.9rem;margin-bottom:20px;'>For security, installation is locked. To re-run the installer, delete the file <code>storage/installed.lock</code>.</p>
                <a href='login.php' class='btn btn-primary' style='display:inline-block;padding:10px 20px;text-decoration:none;border-radius:8px;'>Go to Sign In</a>
            </div>
        </body>
        </html>
    ");
}

$step = $_GET['step'] ?? '1';
$errors = [];
$successMessage = '';

// Step 1: Pre-requisites & Database Connection Check
$phpVersion = PHP_VERSION;
$hasPdoMysql = extension_loaded('pdo_mysql');
$hasOpenSsl = extension_loaded('openssl');
$hasMbstring = extension_loaded('mbstring');
$allPrereqsPass = version_compare($phpVersion, '8.0.0', '>=') && $hasPdoMysql && $hasOpenSsl && $hasMbstring;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'install') {
        $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
        $dbPort = (int)($_POST['db_port'] ?? 3306);
        $dbName = trim($_POST['db_name'] ?? 'customer_sales_db');
        $dbUser = trim($_POST['db_user'] ?? 'root');
        $dbPass = $_POST['db_pass'] ?? '';

        $adminName = trim($_POST['admin_name'] ?? '');
        $adminEmail = strtolower(trim($_POST['admin_email'] ?? ''));
        $adminPass = $_POST['admin_pass'] ?? '';
        $seedDemo = !empty($_POST['seed_demo_data']);

        // Validation
        if ($adminName === '') $errors['admin_name'] = 'Admin name is required.';
        if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) $errors['admin_email'] = 'Valid admin email is required.';
        if (strlen($adminPass) < 8) $errors['admin_pass'] = 'Password must be at least 8 characters.';
        if ($dbName === '' || !preg_match('/^[A-Za-z0-9_]+$/', $dbName)) $errors['general'] = 'Database name may only contain letters, numbers, and underscores.';

        if (empty($errors)) {
            try {
                $pdoOptions = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
                if (filter_var(getenv('DB_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN)) {
                    $caPath = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
                    if (file_exists($caPath)) {
                        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                    }
                    $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }

                // Connect and ensure database exists (managed hosts may pre-create it without CREATE DATABASE privilege)
                try {
                    $dsnWithDb = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
                    $pdo = new PDO($dsnWithDb, $dbUser, $dbPass, $pdoOptions);
                } catch (PDOException $dbConnEx) {
                    $dsnWithoutDb = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
                    $pdo = new PDO($dsnWithoutDb, $dbUser, $dbPass, $pdoOptions);
                    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $pdo->exec("USE `{$dbName}`");
                }

                // Strip hardcoded CREATE DATABASE / USE statements so any target DB name works
                $stripDbDirectives = static function (string $sql): string {
                    $sql = preg_replace('/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+`?customer_sales_db`?[^;]*;/i', '', $sql);
                    $sql = preg_replace('/USE\s+`?customer_sales_db`?\s*;/i', '', $sql);
                    return $sql;
                };

                // Execute schema.sql
                $schemaFile = __DIR__ . '/database/schema.sql';
                if (!file_exists($schemaFile)) {
                    throw new Exception("Schema file not found at: {$schemaFile}");
                }
                $schemaSql = $stripDbDirectives(file_get_contents($schemaFile));
                $pdo->exec($schemaSql);

                // Create custom administrator account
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

                // Seed demo data if selected
                if ($seedDemo) {
                    $seedFile = __DIR__ . '/database/seed.sql';
                    if (file_exists($seedFile)) {
                        $seedSql = $stripDbDirectives(file_get_contents($seedFile));
                        $pdo->exec($seedSql);
                        // Re-ensure custom administrator password isn't overwritten if same email
                        $stmt->execute([
                            ':name'  => $adminName,
                            ':email' => $adminEmail,
                            ':hash'  => $passwordHash
                        ]);
                    }
                }

                // Write config/database.php preserving env var overrides
                $configContent = "<?php\n/**\n * Customer & Sales Management System\n * Database Configuration\n */\n\n\$options = [\n    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,\n    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n    PDO::ATTR_EMULATE_PREPARES   => false,\n    PDO::MYSQL_ATTR_INIT_COMMAND => \"SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci\"\n];\n\nif (filter_var(getenv('DB_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN)) {\n    \$caPath = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';\n    if (file_exists(\$caPath)) {\n        \$options[PDO::MYSQL_ATTR_SSL_CA] = \$caPath;\n    }\n    \$options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;\n}\n\nreturn [\n    'host'     => getenv('DB_HOST') ?: " . var_export($dbHost, true) . ",\n    'port'     => getenv('DB_PORT') ?: " . (int)$dbPort . ",\n    'database' => getenv('DB_NAME') ?: " . var_export($dbName, true) . ",\n    'username' => getenv('DB_USER') ?: " . var_export($dbUser, true) . ",\n    'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : " . var_export($dbPass, true) . ",\n    'charset'  => 'utf8mb4',\n    'options'  => \$options,\n];\n";
                @file_put_contents(__DIR__ . '/config/database.php', $configContent);

                // Lock installer
                if (!file_exists(__DIR__ . '/storage')) {
                    @mkdir(__DIR__ . '/storage', 0755, true);
                }
                @file_put_contents($lockFile, "Installed on " . date('Y-m-d H:i:s') . "\nAdmin: {$adminEmail}\n");

                $step = 'complete';
                $successMessage = "Installation completed successfully! You can now log in with your administrator account.";
            } catch (Exception $e) {
                $errors['general'] = "Installation failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Wizard — SalesPulse</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/forms.css">
    <style>
        body { background: #f8fafc; padding: 40px 16px; font-family: 'Inter', sans-serif; }
        .setup-card { max-width: 680px; margin: 0 auto; background: white; border: 1px solid var(--border-color); border-radius: 14px; box-shadow: var(--shadow-md); padding: 36px; }
        .prereq-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 6px; font-size: 0.82rem; font-weight: 600; }
        .prereq-pass { background: #ecfdf5; color: #065f46; }
        .prereq-fail { background: #fef2f2; color: #991b1b; }
    </style>
</head>
<body>
    <div class="setup-card">
        <div style="text-align: center; margin-bottom: 28px;">
            <div class="brand-logo-icon" style="margin: 0 auto 12px; width: 44px; height: 44px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            </div>
            <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-primary);">SalesPulse Setup Wizard</h1>
            <p style="font-size: 0.88rem; color: var(--text-muted); margin-top: 4px;">Initialize database schema &amp; configure primary administrator</p>
        </div>

        <?php if ($step === 'complete'): ?>
            <div class="alert alert-success" style="margin-bottom: 24px;">
                <span class="alert-text"><?= e($successMessage) ?></span>
            </div>
            <div style="text-align: center; padding: 20px 0;">
                <a href="login.php" class="btn btn-primary" style="padding: 12px 28px; font-size: 1rem;">Go to Sign In &rarr;</a>
            </div>
        <?php else: ?>
            <!-- System Requirements Checklist -->
            <div style="background-color: #f8fafc; border: 1px solid var(--border-color); border-radius: 10px; padding: 16px 20px; margin-bottom: 28px;">
                <h3 style="font-size: 0.92rem; font-weight: 700; margin-bottom: 12px;">System Environment Checks</h3>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                    <div>PHP Version &gt;= 8.0: <span class="prereq-badge <?= version_compare($phpVersion, '8.0.0', '>=') ? 'prereq-pass' : 'prereq-fail' ?>"><?= $phpVersion ?></span></div>
                    <div>PDO MySQL Driver: <span class="prereq-badge <?= $hasPdoMysql ? 'prereq-pass' : 'prereq-fail' ?>"><?= $hasPdoMysql ? 'Enabled' : 'Missing' ?></span></div>
                    <div>OpenSSL Extension: <span class="prereq-badge <?= $hasOpenSsl ? 'prereq-pass' : 'prereq-fail' ?>"><?= $hasOpenSsl ? 'Enabled' : 'Missing' ?></span></div>
                    <div>MBString Extension: <span class="prereq-badge <?= $hasMbstring ? 'prereq-pass' : 'prereq-fail' ?>"><?= $hasMbstring ? 'Enabled' : 'Missing' ?></span></div>
                </div>
            </div>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-error"><span class="alert-text"><?= e($errors['general']) ?></span></div>
            <?php endif; ?>

            <form action="setup.php" method="POST">
                <input type="hidden" name="action" value="install">

                <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">1. MySQL Database Configuration</h3>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Database Host</label>
                        <input type="text" name="db_host" class="form-control" value="<?= e($_POST['db_host'] ?? (getenv('DB_HOST') ?: '127.0.0.1')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Database Port</label>
                        <input type="number" name="db_port" class="form-control" value="<?= e($_POST['db_port'] ?? (getenv('DB_PORT') ?: '3306')) ?>" required>
                    </div>
                </div>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label class="form-label">Database Name</label>
                        <input type="text" name="db_name" class="form-control" value="<?= e($_POST['db_name'] ?? (getenv('DB_NAME') ?: 'customer_sales_db')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Database User</label>
                        <input type="text" name="db_user" class="form-control" value="<?= e($_POST['db_user'] ?? (getenv('DB_USER') ?: 'root')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Database Password</label>
                        <input type="password" name="db_pass" class="form-control" value="<?= e($_POST['db_pass'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '')) ?>" placeholder="Leave blank if none">
                    </div>
                </div>

                <h3 style="font-size: 1.05rem; font-weight: 700; margin: 24px 0 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">2. Initial Administrator Setup</h3>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label class="form-label">Administrator Name</label>
                        <input type="text" name="admin_name" class="form-control" value="<?= e($_POST['admin_name'] ?? 'System Administrator') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Administrator Email</label>
                        <input type="email" name="admin_email" class="form-control" value="<?= e($_POST['admin_email'] ?? 'admin@example.com') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Admin Password (min 8 chars)</label>
                        <input type="password" name="admin_pass" class="form-control" value="Admin@123456" required>
                    </div>
                </div>

                <div class="toggle-group" style="margin-top: 10px;">
                    <label class="toggle-switch">
                        <input type="checkbox" name="seed_demo_data" value="1" checked>
                        <span class="slider"></span>
                    </label>
                    <span class="toggle-label">Seed realistic demo customers and transactions (Recommended for local evaluation)</span>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="padding: 14px; font-size: 1rem; margin-top: 20px;">
                    Execute Setup &amp; Initialize Database
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
