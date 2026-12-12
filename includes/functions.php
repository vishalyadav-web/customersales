<?php
/**
 * Global Helper Functions
 */

use App\Database;

/**
 * Escape HTML output securely against XSS
 */
function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format currency with symbol and thousands separators
 */
function format_currency(float|int|string $amount, ?string $symbol = null): string
{
    $sym = $symbol ?? DEFAULT_CURRENCY_SYMBOL;
    $num = (float)$amount;
    return $sym . ' ' . number_format($num, 2);
}

/**
 * Format date string safely
 */
function format_date(?string $date, string $format = 'd M Y'): string
{
    if (empty($date)) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

/**
 * Get dynamic application base URL
 */
function get_base_url(): string
{
    static $cachedUrl = null;
    if ($cachedUrl !== null) {
        return $cachedUrl;
    }

    $appConfig = require CONFIG_PATH . '/app.php';
    $cachedUrl = rtrim($appConfig['base_url'], '/');
    return $cachedUrl;
}

/**
 * Safe redirect
 */
function redirect(string $path): void
{
    $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
        ? $path
        : get_base_url() . '/' . ltrim($path, '/');

    header("Location: {$url}");
    exit;
}

/**
 * Set flash alert message in session
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][$type][] = $message;
}

/**
 * Get flash messages by type and clear them
 */
function get_flash(string $type): array
{
    $messages = $_SESSION['flash'][$type] ?? [];
    unset($_SESSION['flash'][$type]);
    return $messages;
}

/**
 * Check if flash messages exist
 */
function has_flash(?string $type = null): bool
{
    if ($type !== null) {
        return !empty($_SESSION['flash'][$type]);
    }
    return !empty($_SESSION['flash']);
}

/**
 * Retrieve application settings with memory cache
 */
function get_setting(string $key, ?string $default = null): ?string
{
    static $settingsCache = null;

    if ($settingsCache === null) {
        $settingsCache = [];
        try {
            $db = Database::getConnection();
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
            while ($row = $stmt->fetch()) {
                $settingsCache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            // Silently fallback if table doesn't exist yet (e.g. during install)
        }
    }

    return $settingsCache[$key] ?? $default;
}

/**
 * Return styled badge HTML for payment status
 */
function status_badge_html(string $status): string
{
    $sanitized = e($status);
    $class = match ($status) {
        'Paid'    => 'badge-paid',
        'Partial' => 'badge-partial',
        'Pending' => 'badge-pending',
        default   => 'badge-secondary',
    };

    $icon = match ($status) {
        'Paid'    => '<span class="status-dot dot-paid"></span>',
        'Partial' => '<span class="status-dot dot-partial"></span>',
        'Pending' => '<span class="status-dot dot-pending"></span>',
        default   => '',
    };

    return "<span class=\"badge {$class}\">{$icon}{$sanitized}</span>";
}

/**
 * Format numeric values for integer-stepped HTML inputs without losing non-zero decimals
 */
function format_input_number(float|int|string|null $value, string $fallback = ''): string
{
    if ($value === null || $value === '') {
        return $fallback;
    }
    $str = trim((string)$value);
    if ($str === '') {
        return $fallback;
    }
    if (str_contains($str, '.')) {
        $str = rtrim(rtrim($str, '0'), '.');
        if ($str === '' || $str === '-') {
            $str = '0';
        }
    }
    return $str;
}

