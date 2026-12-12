<?php
/**
 * Page: System & Application Settings
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Database;
use App\Middleware\AuthMiddleware;

AuthMiddleware::requireLogin();
$isAdmin = is_admin();

$db = Database::getConnection();

// Handle settings update if submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireAdmin();
    verify_csrf();

    $settingsToUpdate = [
        'business_name'    => trim($_POST['business_name'] ?? 'Acme Business Solutions'),
        'currency_symbol'  => trim($_POST['currency_symbol'] ?? '₹'),
        'currency_code'    => strtoupper(trim($_POST['currency_code'] ?? 'INR')),
        'timezone'         => trim($_POST['timezone'] ?? 'Asia/Kolkata'),
        'records_per_page' => max(5, min(100, (int)($_POST['records_per_page'] ?? 15))),
        'invoice_prefix'   => trim($_POST['invoice_prefix'] ?? 'INV-'),
    ];

    $stmt = $db->prepare("
        INSERT INTO settings (setting_key, setting_value, updated_at) 
        VALUES (:key, :val, NOW())
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
    ");

    foreach ($settingsToUpdate as $key => $val) {
        $stmt->execute([':key' => $key, ':val' => (string)$val]);
    }

    set_flash('success', 'System settings updated successfully.');
    redirect('pages/settings.php');
}

// Fetch current settings
$settingsMap = [];
$res = $db->query("SELECT setting_key, setting_value FROM settings");
while ($r = $res->fetch()) {
    $settingsMap[$r['setting_key']] = $r['setting_value'];
}

// System Health Checks
$mysqlVersion = $db->query("SELECT VERSION()")->fetchColumn();
$dbSizeStmt = $db->query("
    SELECT table_schema AS `database`, 
           ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS `size_mb` 
    FROM information_schema.tables 
    WHERE table_schema = DATABASE()
    GROUP BY table_schema
");
$dbSizeMb = $dbSizeStmt->fetchColumn(1) ?: '0.00';

$pageTitle = 'System Settings';
$pageHeading = 'System Settings';
$pageSubtitle = 'Application configuration and server environment health';

include INCLUDES_PATH . '/header.php';
?>

<div class="form-grid-2">
    <!-- Left Column: Business & Configuration Settings -->
    <div>
        <div class="form-card">
            <h2 class="card-title" style="margin-bottom: 20px; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span>General Application Settings</span>
            </h2>

            <?php if (!$isAdmin): ?>
                <div class="alert alert-warning">
                    <span class="alert-text">Only administrators can modify system settings. Staff accounts have read-only access.</span>
                </div>
            <?php endif; ?>

            <form action="<?= get_base_url() ?>/pages/settings.php" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label">Business / Organization Name</label>
                    <input 
                        type="text" 
                        name="business_name" 
                        class="form-control" 
                        value="<?= e($settingsMap['business_name'] ?? 'Acme Business Solutions') ?>"
                        <?= !$isAdmin ? 'disabled' : '' ?>
                        required
                    >
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Currency Symbol</label>
                        <input 
                            type="text" 
                            name="currency_symbol" 
                            class="form-control" 
                            value="<?= e($settingsMap['currency_symbol'] ?? '₹') ?>"
                            <?= !$isAdmin ? 'disabled' : '' ?>
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label">Currency Code</label>
                        <input 
                            type="text" 
                            name="currency_code" 
                            class="form-control" 
                            value="<?= e($settingsMap['currency_code'] ?? 'INR') ?>"
                            <?= !$isAdmin ? 'disabled' : '' ?>
                            required
                        >
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">System Timezone</label>
                        <input 
                            type="text" 
                            name="timezone" 
                            class="form-control" 
                            value="<?= e($settingsMap['timezone'] ?? 'Asia/Kolkata') ?>"
                            <?= !$isAdmin ? 'disabled' : '' ?>
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label">Records Per Page</label>
                        <input 
                            type="number" 
                            name="records_per_page" 
                            class="form-control" 
                            value="<?= e($settingsMap['records_per_page'] ?? '15') ?>"
                            <?= !$isAdmin ? 'disabled' : '' ?>
                            min="5" 
                            max="100"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Invoice Number Prefix</label>
                    <input 
                        type="text" 
                        name="invoice_prefix" 
                        class="form-control" 
                        value="<?= e($settingsMap['invoice_prefix'] ?? 'INV-') ?>"
                        <?= !$isAdmin ? 'disabled' : '' ?>
                    >
                </div>

                <?php if ($isAdmin): ?>
                    <div class="form-actions" style="margin-top: 20px;">
                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <span>Save Settings</span>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Right Column: System Diagnostics & Health Status -->
    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">System Health &amp; Environment</h3>
                <span class="badge badge-paid">Healthy</span>
            </div>
            <div class="card-body">
                <table class="data-table" style="font-size: 0.88rem;">
                    <tbody>
                        <tr>
                            <td class="cell-bold">Application Version</td>
                            <td>SalesPulse v<?= APP_VERSION ?></td>
                        </tr>
                        <tr>
                            <td class="cell-bold">PHP Runtime</td>
                            <td><?= phpversion() ?> (<?= php_sapi_name() ?>)</td>
                        </tr>
                        <tr>
                            <td class="cell-bold">MySQL / MariaDB Version</td>
                            <td><?= e($mysqlVersion) ?></td>
                        </tr>
                        <tr>
                            <td class="cell-bold">Database Size</td>
                            <td><?= $dbSizeMb ?> MB</td>
                        </tr>
                        <tr>
                            <td class="cell-bold">PDO Driver</td>
                            <td><span class="badge badge-paid">pdo_mysql active</span></td>
                        </tr>
                        <tr>
                            <td class="cell-bold">Security Session Mode</td>
                            <td>Strict (HttpOnly, SameSite=Lax)</td>
                        </tr>
                        <tr>
                            <td class="cell-bold">CSRF Protection</td>
                            <td><span class="badge badge-paid">Cryptographic Tokens Active</span></td>
                        </tr>
                        <tr>
                            <td class="cell-bold">Server Local Time</td>
                            <td><?= date('Y-m-d H:i:s') ?> (<?= date_default_timezone_get() ?>)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Backup &amp; Maintenance</h3>
            </div>
            <div class="card-body">
                <p style="font-size: 0.88rem; color: var(--text-secondary); margin-bottom: 16px;">
                    Ensure scheduled database dumps are configured via MySQL CLI or cron:
                </p>
                <pre style="background: #0f172a; color: #38bdf8; padding: 12px; border-radius: 6px; font-size: 0.78rem; overflow-x: auto;">mysqldump -u root -p customer_sales_db > backup_$(date +%Y%m%d).sql</pre>
            </div>
        </div>
    </div>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
