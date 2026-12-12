<?php
/**
 * Customer & Sales Management System
 * Application Environment Configuration
 */

// Determine base URL dynamically if not explicitly specified
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$scriptDir = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])) : '';
// Strip trailing slashes or subfolder prefixes to find root
$cleanBase = rtrim($scriptDir, '/');
if (substr($cleanBase, -6) === '/pages' || substr($cleanBase, -8) === '/actions' || substr($cleanBase, -4) === '/api') {
    $cleanBase = dirname($cleanBase);
}
$autoBaseUrl = rtrim($protocol . $host . $cleanBase, '/');

return [
    'name'           => 'Customer & Sales Hub',
    'env'            => getenv('APP_ENV') ?: 'development',
    'debug'          => getenv('APP_DEBUG') !== false ? (bool)getenv('APP_DEBUG') : true,
    'base_url'       => getenv('APP_URL') ?: $autoBaseUrl,
    'timezone'       => getenv('APP_TIMEZONE') ?: 'Asia/Kolkata',
    'session_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'currency'       => '₹',
    'currency_code'  => 'INR',
];
