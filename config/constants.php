<?php
/**
 * Customer & Sales Management System
 * System Constants Definition
 */

// Application Info
if (!defined('APP_NAME')) define('APP_NAME', 'Customer & Sales Hub');
if (!defined('APP_SHORT_NAME')) define('APP_SHORT_NAME', 'CSMS');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');

// Paths (Normalized with forward slashes)
if (!defined('ROOT_PATH')) define('ROOT_PATH', dirname(__DIR__));
if (!defined('CONFIG_PATH')) define('CONFIG_PATH', ROOT_PATH . '/config');
if (!defined('INCLUDES_PATH')) define('INCLUDES_PATH', ROOT_PATH . '/includes');
if (!defined('PAGES_PATH')) define('PAGES_PATH', ROOT_PATH . '/pages');
if (!defined('SRC_PATH')) define('SRC_PATH', ROOT_PATH . '/src');
if (!defined('STORAGE_PATH')) define('STORAGE_PATH', ROOT_PATH . '/storage');
if (!defined('LOGS_PATH')) define('LOGS_PATH', STORAGE_PATH . '/logs');

// Session & Security Keys
if (!defined('SESSION_NAME')) define('SESSION_NAME', 'CSMS_SESSION');
if (!defined('SESSION_USER_KEY')) define('SESSION_USER_KEY', 'csms_auth_user');
if (!defined('CSRF_TOKEN_KEY')) define('CSRF_TOKEN_KEY', 'csms_csrf_token');
if (!defined('CSRF_HEADER_KEY')) define('CSRF_HEADER_KEY', 'HTTP_X_CSRF_TOKEN');

// Security & Rate Limiting
if (!defined('MAX_LOGIN_ATTEMPTS')) define('MAX_LOGIN_ATTEMPTS', 5);
if (!defined('LOGIN_LOCKOUT_MINUTES')) define('LOGIN_LOCKOUT_MINUTES', 15);
if (!defined('SESSION_LIFETIME_SECONDS')) define('SESSION_LIFETIME_SECONDS', 7200); // 2 hours

// Payment Statuses
if (!defined('STATUS_PAID')) define('STATUS_PAID', 'Paid');
if (!defined('STATUS_PENDING')) define('STATUS_PENDING', 'Pending');
if (!defined('STATUS_PARTIAL')) define('STATUS_PARTIAL', 'Partial');

const PAYMENT_STATUSES = [
    STATUS_PAID => 'Paid',
    STATUS_PENDING => 'Pending',
    STATUS_PARTIAL => 'Partial',
];

// Payment Methods
const PAYMENT_METHODS = [
    'Cash' => 'Cash',
    'UPI' => 'UPI / QR Code',
    'Card' => 'Debit / Credit Card',
    'Bank Transfer' => 'Bank Transfer (NEFT/RTGS/IMPS)',
    'Other' => 'Other / Cheque',
];

// User Roles
if (!defined('ROLE_ADMIN')) define('ROLE_ADMIN', 'admin');
if (!defined('ROLE_STAFF')) define('ROLE_STAFF', 'staff');

const USER_ROLES = [
    ROLE_ADMIN => 'Administrator',
    ROLE_STAFF => 'Staff Member',
];

// UI Defaults
if (!defined('DEFAULT_CURRENCY_SYMBOL')) define('DEFAULT_CURRENCY_SYMBOL', '₹');
if (!defined('DEFAULT_CURRENCY_CODE')) define('DEFAULT_CURRENCY_CODE', 'INR');
if (!defined('DEFAULT_PER_PAGE')) define('DEFAULT_PER_PAGE', 15);
if (!defined('DEFAULT_TIMEZONE')) define('DEFAULT_TIMEZONE', 'Asia/Kolkata');
