<?php
/**
 * Customer & Sales Management System (CSMS)
 * Root Index Route
 */

require_once __DIR__ . '/includes/bootstrap.php';

// If system is not configured yet, redirect to setup
$configFile = __DIR__ . '/config/database.php';
$lockFile = __DIR__ . '/storage/installed.lock';

if (!file_exists($configFile) && !file_exists($lockFile)) {
    redirect('setup.php');
}

if (is_logged_in()) {
    redirect('pages/dashboard.php');
} else {
    redirect('login.php');
}
