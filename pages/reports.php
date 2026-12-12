<?php
/**
 * Page: Reports & Financial Analytics
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\ReportService;

AuthMiddleware::requireLogin();

$service = new ReportService();

$period = trim($_GET['period'] ?? 'monthly');
$customFrom = $_GET['from_date'] ?? null;
$customTo = $_GET['to_date'] ?? null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$report = $service->generateReport($period, $customFrom, $customTo, $page, $perPage);

$summary = $report['summary'];
$trend = $report['trend'];
$statusRows = $report['status_breakdown'];
$methodRows = $report['method_breakdown'];
$topCustomers = $report['top_customers'];
$txnResult = $report['transactions'];
$transactions = $txnResult['data'];
$totalTxns = $txnResult['total'];
$totalPages = $txnResult['total_pages'];

$currency = get_setting('currency_symbol', DEFAULT_CURRENCY_SYMBOL);
$pageTitle = 'Reports & Financial Analytics';
$pageHeading = 'Financial Reports & Analytics';
$pageSubtitle = "Audit & business performance report — {$report['period_label']}";
$pageScript = 'reports';

// Trend series for Chart.js
$trendLabels = [];
$trendSales = [];
$trendProfit = [];
foreach ($trend as $t) {
    $trendLabels[] = $t['period_label'];
    $trendSales[] = (float)$t['total_sales'];
    $trendProfit[] = (float)$t['total_profit'];
}

// Payment method series for Chart.js
$methodLabels = [];
$methodData = [];
foreach ($methodRows as $m) {
    $methodLabels[] = $m['payment_method'];
    $methodData[] = (float)$m['total_amount'];
}

function build_report_url(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    return '?' . http_build_query($params);
}

include INCLUDES_PATH . '/header.php';
?>

<!-- Report Period Filter Toolbar -->
<div class="card" style="margin-bottom: 24px;">
    <form action="" method="GET" class="table-toolbar">
        <div class="table-filters" style="align-items: center;">
            <label style="font-size: 0.86rem; font-weight: 600; color: var(--text-secondary);">Reporting Period:</label>
            <select name="period" id="reportPeriodSelect" class="filter-control">
                <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>Daily (Today)</option>
                <option value="weekly" <?= $period === 'weekly' ? 'selected' : '' ?>>Weekly (Last 7 Days)</option>
                <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Monthly (Current Month)</option>
                <option value="6months" <?= $period === '6months' ? 'selected' : '' ?>>Last 6 Months</option>
                <option value="yearly" <?= $period === 'yearly' ? 'selected' : '' ?>>Yearly (Current Year)</option>
                <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
            </select>

            <!-- Custom date range pickers -->
            <div id="customDateRangeWrap" style="display: <?= $period === 'custom' ? 'flex' : 'none' ?>; align-items:center; gap: 8px;">
                <input type="date" name="from_date" class="filter-control" value="<?= e($customFrom ?? $report['from_date']) ?>" title="From Date">
                <span style="color: var(--text-muted);">&mdash;</span>
                <input type="date" name="to_date" class="filter-control" value="<?= e($customTo ?? $report['to_date']) ?>" title="To Date">
            </div>

            <button type="submit" class="btn btn-primary btn-sm">Generate Report</button>
        </div>

        <a href="<?= get_base_url() ?>/actions/export-records.php?period=<?= urlencode($period) ?>&from_date=<?= urlencode($customFrom ?? '') ?>&to_date=<?= urlencode($customTo ?? '') ?>" class="btn btn-secondary btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span>Download CSV Report</span>
        </a>
    </form>
</div>

<!-- Primary Report Summary Metrics Cards -->
<div class="kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));">
    <div class="kpi-card kpi-sales">
        <div class="kpi-content">
            <span class="kpi-label">Total Sales</span>
            <span class="kpi-value"><?= format_currency($summary['total_sales'], $currency) ?></span>
            <span class="kpi-subtext">Gross billed revenue</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
    </div>

    <div class="kpi-card kpi-profit">
        <div class="kpi-content">
            <span class="kpi-label">Total Net Profit</span>
            <span class="kpi-value"><?= format_currency($summary['total_profit'], $currency) ?></span>
            <span class="kpi-subtext">Net earnings realized</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
        </div>
    </div>

    <div class="kpi-card kpi-txns">
        <div class="kpi-content">
            <span class="kpi-label">Transactions</span>
            <span class="kpi-value"><?= number_format($summary['total_transactions']) ?></span>
            <span class="kpi-subtext">Unique Clients: <?= number_format($summary['unique_customers']) ?></span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
    </div>

    <div class="kpi-card kpi-customers">
        <div class="kpi-content">
            <span class="kpi-label">Avg Transaction Value</span>
            <span class="kpi-value"><?= format_currency($summary['avg_transaction_value'], $currency) ?></span>
            <span class="kpi-subtext">Per order average</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><line x1="12" y1="6" x2="12" y2="8"/><line x1="12" y1="16" x2="12" y2="18"/></svg>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-content">
            <span class="kpi-label">Collected vs Outstanding</span>
            <span class="kpi-value" style="font-size: 1.25rem; color: #059669;"><?= format_currency($summary['total_paid'], $currency) ?></span>
            <span class="kpi-subtext" style="color: <?= $summary['total_outstanding'] > 0 ? 'var(--danger-text)' : 'var(--text-muted)' ?>;">
                Due: <?= format_currency($summary['total_outstanding'], $currency) ?>
            </span>
        </div>
    </div>
</div>

<!-- Charts Section: Sales & Profit Bar (Left) + Payment Methods (Right) -->
<div class="charts-grid-2-1">
    <div class="chart-card">
        <div class="chart-header">
            <div>
                <h3 class="chart-title">Sales &amp; Profit Performance</h3>
                <span class="page-subtitle">Period distribution (<?= e($report['period_label']) ?>)</span>
            </div>
        </div>
        <div class="chart-body">
            <canvas 
                id="reportTrendChart"
                data-labels="<?= e(json_encode($trendLabels)) ?>"
                data-sales="<?= e(json_encode($trendSales)) ?>"
                data-profit="<?= e(json_encode($trendProfit)) ?>"
                data-currency="<?= e($currency) ?>"
            ></canvas>
        </div>
    </div>

    <div class="chart-card">
        <div class="chart-header">
            <div>
                <h3 class="chart-title">Payment Methods</h3>
                <span class="page-subtitle">Revenue by collection channel</span>
            </div>
        </div>
        <div class="chart-body" style="display:flex; align-items:center; justify-content:center;">
            <canvas 
                id="paymentMethodChart"
                data-labels="<?= e(json_encode($methodLabels)) ?>"
                data-data="<?= e(json_encode($methodData)) ?>"
                data-currency="<?= e($currency) ?>"
            ></canvas>
        </div>
    </div>
</div>

<!-- Secondary Tables: Payment Status Breakdown & Top Customers in Period -->
<div class="dashboard-details-grid" style="margin-bottom: 24px;">
    <!-- Status Breakdown Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Settlement Status Summary</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th class="cell-numeric">Transactions</th>
                        <th class="cell-numeric">Gross Amount</th>
                        <th class="cell-numeric">Amount Collected</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($statusRows)): ?>
                        <tr><td colspan="4" class="cell-muted" style="text-align:center;">No data available.</td></tr>
                    <?php else: ?>
                        <?php foreach ($statusRows as $st): ?>
                            <tr>
                                <td><?= status_badge_html($st['payment_status']) ?></td>
                                <td class="cell-numeric cell-bold"><?= number_format($st['count']) ?></td>
                                <td class="cell-numeric cell-bold"><?= format_currency($st['total_amount'], $currency) ?></td>
                                <td class="cell-numeric" style="color: #059669; font-weight:600;"><?= format_currency($st['total_paid'], $currency) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Clients Table in Period -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Top Clients (This Period)</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th class="cell-numeric">Orders</th>
                        <th class="cell-numeric">Sales Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topCustomers)): ?>
                        <tr><td colspan="3" class="cell-muted" style="text-align:center;">No client orders.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topCustomers as $tc): ?>
                            <tr>
                                <td>
                                    <a href="<?= get_base_url() ?>/pages/customer-details.php?id=<?= $tc['id'] ?>" style="font-weight: 600; color: var(--text-primary);">
                                        <?= e($tc['name']) ?>
                                    </a>
                                </td>
                                <td class="cell-numeric"><?= $tc['transaction_count'] ?></td>
                                <td class="cell-numeric cell-bold" style="color: var(--primary);">
                                    <?= format_currency($tc['total_sales'], $currency) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Detailed Filtered Transactions Table -->
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Detailed Transactions Ledger</h3>
            <span class="page-subtitle">Showing <?= count($transactions) ?> of <?= $totalTxns ?> records matching criteria</span>
        </div>
        <a href="<?= get_base_url() ?>/actions/export-records.php?period=<?= urlencode($period) ?>&from_date=<?= urlencode($customFrom ?? '') ?>&to_date=<?= urlencode($customTo ?? '') ?>" class="btn btn-secondary btn-sm">
            Export to CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Product / Service</th>
                    <th class="cell-numeric">Sales Amount</th>
                    <th class="cell-numeric">Cost</th>
                    <th class="cell-numeric">Profit</th>
                    <th class="cell-numeric">Paid</th>
                    <th>Status</th>
                    <th>Method</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="10" class="cell-muted" style="text-align:center; padding: 24px;">No records match the selected date period.</td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td class="cell-bold">
                                <a href="<?= get_base_url() ?>/pages/records.php?search=<?= urlencode($txn['invoice_no']) ?>">
                                    <?= e($txn['invoice_no']) ?>
                                </a>
                            </td>
                            <td class="cell-muted"><?= format_date($txn['transaction_date']) ?></td>
                            <td><?= e($txn['customer_name']) ?></td>
                            <td><?= e($txn['product_service']) ?></td>
                            <td class="cell-numeric cell-bold"><?= format_currency($txn['sales_amount'], $currency) ?></td>
                            <td class="cell-numeric cell-muted"><?= format_currency($txn['cost_amount'], $currency) ?></td>
                            <td class="cell-numeric" style="color: var(--success-text); font-weight:600;"><?= format_currency($txn['profit_amount'], $currency) ?></td>
                            <td class="cell-numeric" style="color: #059669; font-weight:600;"><?= format_currency($txn['paid_amount'], $currency) ?></td>
                            <td><?= status_badge_html($txn['payment_status']) ?></td>
                            <td class="cell-muted"><?= e($txn['payment_method']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination-wrapper">
            <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalTxns ?> records)</span>
            <div class="pagination-controls">
                <a href="<?= build_report_url(['page' => 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&laquo;</a>
                <a href="<?= build_report_url(['page' => $page - 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&lsaquo;</a>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <a href="<?= build_report_url(['page' => $p]) ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <a href="<?= build_report_url(['page' => $page + 1]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&rsaquo;</a>
                <a href="<?= build_report_url(['page' => $totalPages]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&raquo;</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
