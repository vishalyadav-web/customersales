<?php
/**
 * Automated Test Suite: Validation & Sanitization Tests
 * Run via CLI: php tests/validation-tests.php
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';


$passed = 0;
$failed = 0;

function assert_test(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$message}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$message}\n";
    }
}

echo "====================================================\n";
echo "  SalesPulse — Validation & Security Test Suite\n";
echo "====================================================\n\n";

echo "Running Email Validation Tests...\n";
assert_test(Validator::email('admin@example.com'), 'Valid standard email accepts');
assert_test(Validator::email('user.name+tag@company.co.in'), 'Complex subdomain email accepts');
assert_test(!Validator::email('plainaddress'), 'Plain string without domain rejects');
assert_test(!Validator::email('@missingusername.com'), 'Missing username rejects');
assert_test(!Validator::email('user@.com'), 'Missing domain label rejects');

echo "\nRunning Phone Number Validation Tests...\n";
assert_test(Validator::phone('+91 98201 12345'), 'International format with spaces accepts');
assert_test(Validator::phone('9811254321'), 'Standard 10-digit number accepts');
assert_test(!Validator::phone('123'), 'Too short phone number rejects (< 7 digits)');
assert_test(!Validator::phone('phone-number-string-with-letters'), 'Alphanumeric string rejects');

echo "\nRunning Financial & Quantity Validation Tests...\n";
assert_test(Validator::positiveNumber('45000.50'), 'Positive float string accepts');
assert_test(Validator::positiveNumber(100), 'Positive integer accepts');
assert_test(!Validator::positiveNumber('-50.00'), 'Negative number rejects');
assert_test(!Validator::positiveNumber('0.00', false), 'Zero rejects when zero disallowed');
assert_test(Validator::positiveNumber('0.00', true), 'Zero accepts when zero allowed');
assert_test(!Validator::positiveNumber('abc'), 'Non-numeric string rejects');

echo "\nRunning Date Validation Tests...\n";
assert_test(Validator::date('2026-10-14'), 'Valid ISO date format YYYY-MM-DD accepts');
assert_test(!Validator::date('14/10/2026'), 'Non-standard slash format rejects');
assert_test(!Validator::date('2026-02-30'), 'Non-existent leap date rejects');
assert_test(!Validator::date('invalid-date'), 'Arbitrary string rejects');

echo "\nRunning CSRF Protection Tests...\n";
$token = App\Middleware\CsrfMiddleware::generateToken();
assert_test(!empty($token) && strlen($token) === 64, 'Generated CSRF token is 64 hex chars');
assert_test(App\Middleware\CsrfMiddleware::validateToken($token), 'Generated token validates correctly');
assert_test(!App\Middleware\CsrfMiddleware::validateToken('forged_fake_token'), 'Forged token rejected');

echo "\nRunning Text Sanitization Tests...\n";
$dirtyInput = "<script>alert('XSS');</script><b>Valid Text</b>";
$sanitized = Validator::sanitizeText($dirtyInput);
assert_test(strpos($sanitized, '<script>') === false, 'Script tags stripped');
assert_test($sanitized === "alert('XSS');Valid Text", 'Tags correctly stripped');

echo "\n====================================================\n";
echo "Test Summary: {$passed} Passed, {$failed} Failed\n";
echo "====================================================\n\n";

if ($failed > 0) {
    exit(1);
}
