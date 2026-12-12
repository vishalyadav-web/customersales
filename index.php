<?php
/**
 * Customer & Sales Management System (CSMS)
 * Root Index Route
 */

require_once __DIR__ . '/includes/bootstrap.php';

// If system is not configured/installed yet, redirect to setup
$configFile = __DIR__ . '/config/database.php';
$lockFile = __DIR__ . '/storage/installed.lock';

if (!file_exists($lockFile)) {
    $needsSetup = !file_exists($configFile);
    if (!$needsSetup) {
        try {
            $db = App\Database::getConnection();
            $db->query("SELECT 1 FROM users LIMIT 1");
        } catch (Throwable $e) {
            $needsSetup = true;
        }
    }
    if ($needsSetup) {
        redirect('setup.php');
    }
}

if (is_logged_in()) {
    redirect('pages/dashboard.php');
} else {
    redirect('login.php');
}
