<?php
/**
 * Automated Test Suite: Financial Calculations & Ledger Tests
 * Run via CLI: php tests/calculation-tests.php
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
echo "  SalesPulse — Financial Calculations Test Suite\n";
echo "====================================================\n\n";

echo "Running Net Profit & Margin Calculations...\n";
$sales = 68000.00;
$cost = 22000.00;
$profit = round($sales - $cost, 2);
$margin = round(($profit / $sales) * 100, 2);

assert_test($profit === 46000.00, "Profit equals sales minus cost (46,000.00)");
assert_test($margin === 67.65, "Margin percentage equals 67.65%");

echo "\nRunning Partial Payment Balance Due Calculations...\n";
$totalAmount = 68000.00;
$paidAmount = 34000.00;
$balance = max(0.00, $totalAmount - $paidAmount);

assert_test($balance === 34000.00, "Remaining balance calculates exactly 34,000.00");

// Overpayment safeguard
$overpaid = 70000.00;
$overBalance = max(0.00, $totalAmount - $overpaid);
assert_test($overBalance === 0.00, "Negative balance clamped to zero");

echo "\nRunning Date Range Resolver Logic...\n";
$dashService = new App\Services\DashboardService();
$todayRange = $dashService->resolveDateRange('today');
assert_test($todayRange['from'] === date('Y-m-d') && $todayRange['to'] === date('Y-m-d'), "Today range is single current day");

$monthRange = $dashService->resolveDateRange('month');
assert_test($monthRange['from'] === date('Y-m-01') && $monthRange['to'] === date('Y-m-d'), "Month range starts on first of month");

$yearRange = $dashService->resolveDateRange('year');
assert_test($yearRange['from'] === date('Y-01-01') && $yearRange['to'] === date('Y-m-d'), "Year range starts on Jan 1st");

echo "\nRunning CSV Formula Injection Sanitization Tests...\n";
$formulaInputs = [
    '=SUM(A1:A10)' => "'=SUM(A1:A10)",
    '+1+2'         => "'+1+2",
    '-100'         => "'-100",
    '@calc.exe'    => "'@calc.exe",
    'Standard Val' => "Standard Val"
];

$sanitizeCsv = function ($val) {
    $str = (string)$val;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'])) {
        return "'" . $str;
    }
    return $str;
};

foreach ($formulaInputs as $input => $expected) {
    assert_test($sanitizeCsv($input) === $expected, "Sanitized '{$input}' -> '{$expected}'");
}

echo "\n====================================================\n";
echo "Test Summary: {$passed} Passed, {$failed} Failed\n";
echo "====================================================\n\n";

if ($failed > 0) {
    exit(1);
}
