<?php
/**
 * Page: Dashboard
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\DashboardService;

AuthMiddleware::requireLogin();

$period = trim($_GET['period'] ?? 'month');
$dashboardService = new DashboardService();
$dashData = $dashboardService->getDashboardData($period);

$currency = get_setting('currency_symbol', DEFAULT_CURRENCY_SYMBOL);
$pageTitle = 'Dashboard Overview';
$pageHeading = 'Business Dashboard';
$pageSubtitle = "Real-time summary & financial performance — {$dashData['period_label']}";
$pageScript = 'dashboard';

include INCLUDES_PATH . '/header.php';
?>

<!-- Period Filter Toolbar -->
<div class="dashboard-toolbar">
    <div class="period-pill-group">
        <a href="?period=today" class="period-pill <?= $period === 'today' ? 'active' : '' ?>">Today</a>
        <a href="?period=week" class="period-pill <?= $period === 'week' ? 'active' : '' ?>">This Week</a>
        <a href="?period=month" class="period-pill <?= $period === 'month' ? 'active' : '' ?>">This Month</a>
        <a href="?period=6months" class="period-pill <?= $period === '6months' ? 'active' : '' ?>">Last 6 Months</a>
        <a href="?period=year" class="period-pill <?= $period === 'year' ? 'active' : '' ?>">This Year</a>
        <a href="?period=all" class="period-pill <?= $period === 'all' ? 'active' : '' ?>">All Time</a>
    </div>

    <div class="toolbar-actions">
        <a href="<?= get_base_url() ?>/pages/add-record.php" class="btn btn-primary btn-sm">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>+ Add Transaction</span>
        </a>
        <a href="<?= get_base_url() ?>/pages/reports.php" class="btn btn-secondary btn-sm">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            <span>View Full Report</span>
        </a>
    </div>
</div>

<!-- Primary KPI Stat Cards -->
<div class="kpi-grid">
    <!-- Today's Sales -->
    <div class="kpi-card kpi-sales">
        <div class="kpi-content">
            <span class="kpi-label">Today's Sales</span>
            <span class="kpi-value"><?= format_currency($dashData['today_kpis']['sales'], $currency) ?></span>
            <span class="kpi-subtext"><?= number_format($dashData['today_kpis']['transactions']) ?> orders booked today</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
    </div>

    <!-- Today's Profit -->
    <div class="kpi-card kpi-profit">
        <div class="kpi-content">
            <span class="kpi-label">Today's Profit</span>
            <span class="kpi-value"><?= format_currency($dashData['today_kpis']['profit'], $currency) ?></span>
            <span class="kpi-subtext">Net margin realized today</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
        </div>
    </div>

    <!-- Period Transactions -->
    <div class="kpi-card kpi-txns">
        <div class="kpi-content">
            <span class="kpi-label">Transactions (<?= e($dashData['period_label']) ?>)</span>
            <span class="kpi-value"><?= number_format($dashData['period_kpis']['transactions']) ?></span>
            <span class="kpi-subtext"><?= format_currency($dashData['period_kpis']['sales'], $currency) ?> in sales</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
    </div>

    <!-- Total Active Customers -->
    <div class="kpi-card kpi-customers">
        <div class="kpi-content">
            <span class="kpi-label">Total Active Customers</span>
            <span class="kpi-value"><?= number_format($dashData['today_kpis']['customers']) ?></span>
            <span class="kpi-subtext">Across client directory</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
    </div>
</div>

<!-- Charts Grid: Sales & Profit Trend (Left) + Payment Status Donut (Right) -->
<div class="charts-grid-2-1">
    <div class="chart-card">
        <div class="chart-header">
            <div>
                <h2 class="chart-title">Sales &amp; Revenue Trends</h2>
                <span class="page-subtitle">Comparative revenue vs net profit over <?= e($dashData['period_label']) ?></span>
            </div>
            <span class="badge badge-paid">Live Sync</span>
        </div>
        <div class="chart-body">
            <canvas 
                id="salesProfitChart"
                data-labels="<?= e(json_encode($dashData['chart_trend']['labels'])) ?>"
                data-sales="<?= e(json_encode($dashData['chart_trend']['sales'])) ?>"
                data-profit="<?= e(json_encode($dashData['chart_trend']['profit'])) ?>"
                data-currency="<?= e($currency) ?>"
            ></canvas>
        </div>
    </div>

    <div class="chart-card">
        <div class="chart-header">
            <div>
                <h2 class="chart-title">Payment Status</h2>
                <span class="page-subtitle">Settlement health for period</span>
            </div>
        </div>
        <div class="chart-body" style="display: flex; align-items: center; justify-content: center;">
            <canvas 
                id="statusDonutChart"
                data-paid="<?= $dashData['status_breakdown']['Paid']['count'] ?>"
                data-pending="<?= $dashData['status_breakdown']['Pending']['count'] ?>"
                data-partial="<?= $dashData['status_breakdown']['Partial']['count'] ?>"
            ></canvas>
        </div>
    </div>
</div>

<!-- Secondary Details: Recent Transactions Table & Top Customers -->
<div class="dashboard-details-grid">
    <!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Recent Transactions</h2>
                <span class="page-subtitle">Latest recorded customer sales</span>
            </div>
            <a href="<?= get_base_url() ?>/pages/records.php" class="btn btn-secondary btn-sm">View All &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Product / Service</th>
                        <th>Date</th>
                        <th class="cell-numeric">Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dashData['recent_transactions'])): ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state" style="padding: 30px;">
                                    <div class="empty-state-title">No transactions found</div>
                                    <p class="empty-state-desc">Record your first sale to start tracking business performance.</p>
                                    <a href="<?= get_base_url() ?>/pages/add-record.php" class="btn btn-primary btn-sm">+ Add Record</a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dashData['recent_transactions'] as $txn): ?>
                            <tr>
                                <td class="cell-bold">
                                    <a href="<?= get_base_url() ?>/pages/records.php?search=<?= urlencode($txn['invoice_no']) ?>">
                                        <?= e($txn['invoice_no']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div style="font-weight: 600;"><?= e($txn['customer_name']) ?></div>
                                    <div class="cell-muted"><?= e($txn['customer_phone']) ?></div>
                                </td>
                                <td><?= e($txn['product_service']) ?></td>
                                <td class="cell-muted"><?= format_date($txn['transaction_date'], 'd M Y') ?></td>
                                <td class="cell-numeric cell-bold"><?= format_currency($txn['sales_amount'], $currency) ?></td>
                                <td><?= status_badge_html($txn['payment_status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top 5 Customers -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Top Customers</h2>
                <span class="page-subtitle">Ranked by gross sales</span>
            </div>
            <a href="<?= get_base_url() ?>/pages/customers.php" class="btn btn-secondary btn-sm">All Clients</a>
        </div>
        <div class="card-body">
            <?php if (empty($dashData['top_customers'])): ?>
                <div class="empty-state" style="padding: 20px;">
                    <p class="cell-muted">No customer activity in this period.</p>
                </div>
            <?php else: ?>
                <ul class="top-customers-list">
                    <?php foreach ($dashData['top_customers'] as $cust): ?>
                        <li class="top-customer-item">
                            <div class="customer-info-box">
                                <div class="customer-avatar"><?= strtoupper(substr($cust['name'], 0, 1)) ?></div>
                                <div class="customer-names">
                                    <a href="<?= get_base_url() ?>/pages/customer-details.php?id=<?= $cust['id'] ?>" class="customer-primary-name">
                                        <?= e($cust['name']) ?>
                                    </a>
                                    <span class="customer-sub"><?= e($cust['phone']) ?></span>
                                </div>
                            </div>
                            <div class="customer-spend-box">
                                <div class="customer-spend-amount"><?= format_currency($cust['total_sales'], $currency) ?></div>
                                <div class="customer-txn-count"><?= $cust['transaction_count'] ?> orders</div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
