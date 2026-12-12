<?php
/**
 * Application Bootstrap
 * Initializes autoloading, security sessions, error handlers, and core dependencies.
 */

// 1. Load system constants
require_once dirname(__DIR__) . '/config/constants.php';

// 2. Class Autoloader (PSR-4 mapping for App\ namespace to src/ directory)
spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    $baseDir = SRC_PATH . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// 3. Load App Configuration
$appConfig = require CONFIG_PATH . '/app.php';

// 4. Timezone configuration
date_default_timezone_set($appConfig['timezone'] ?? DEFAULT_TIMEZONE);

// 5. Error Reporting & Logging
if (!empty($appConfig['debug'])) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
}

ini_set('log_errors', '1');
$logFile = LOGS_PATH . '/error.log';
if (!file_exists(LOGS_PATH)) {
    @mkdir(LOGS_PATH, 0755, true);
}
ini_set('error_log', $logFile);

// 6. Secure Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    if (!empty($appConfig['session_secure'])) {
        ini_set('session.cookie_secure', '1');
    }

    session_name(SESSION_NAME);
    session_start();
}

// 7. Load helper files
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
require_once INCLUDES_PATH . '/csrf.php';
require_once INCLUDES_PATH . '/validation.php';

// 8. Ensure CSRF token is primed
App\Middleware\CsrfMiddleware::generateToken();
