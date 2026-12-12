<?php
/**
 * Page: Transaction Records Listing
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\TransactionService;

AuthMiddleware::requireLogin();

$service = new TransactionService();

// Extract filters
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? 'all');
$method = trim($_GET['method'] ?? 'all');
$fromDate = $_GET['from_date'] ?? null;
$toDate = $_GET['to_date'] ?? null;
$sort = $_GET['sort'] ?? 'date';
$direction = $_GET['direction'] ?? 'desc';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 15)));

$result = $service->listTransactions([
    'search'     => $search,
    'status'     => $status,
    'method'     => $method,
    'from_date'  => $fromDate,
    'to_date'    => $toDate,
    'sort'       => $sort,
    'direction'  => $direction,
    'page'       => $page,
    'per_page'   => $perPage,
]);

$transactions = $result['data'];
$totalRecords = $result['total'];
$totalPages = $result['total_pages'];
$aggregates = $result['aggregates'];

$currency = get_setting('currency_symbol', DEFAULT_CURRENCY_SYMBOL);
$pageTitle = 'Transactions Directory';
$pageHeading = 'Transaction Records';
$pageSubtitle = "Showing " . count($transactions) . " of {$totalRecords} total records";
$pageScript = 'records';

// Query string builder for pagination & sorting
function build_filter_url(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    return '?' . http_build_query($params);
}

include INCLUDES_PATH . '/header.php';
?>

<!-- Filter & Search Toolbar -->
<div class="card" style="margin-bottom: 20px;">
    <form action="" method="GET" class="table-toolbar">
        <div class="table-filters">
            <!-- Search -->
            <input 
                type="text" 
                name="search" 
                class="filter-control" 
                placeholder="Search invoice, client, product..." 
                value="<?= e($search) ?>"
                style="min-width: 240px;"
            >

            <!-- Status Filter -->
            <select name="status" class="filter-control">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <option value="Paid" <?= $status === 'Paid' ? 'selected' : '' ?>>Paid</option>
                <option value="Partial" <?= $status === 'Partial' ? 'selected' : '' ?>>Partial</option>
                <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
            </select>

            <!-- Method Filter -->
            <select name="method" class="filter-control">
                <option value="all">All Methods</option>
                <?php foreach (PAYMENT_METHODS as $key => $name): ?>
                    <option value="<?= $key ?>" <?= $method === $key ? 'selected' : '' ?>><?= e($key) ?></option>
                <?php endforeach; ?>
            </select>

            <!-- Date Range -->
            <input type="date" name="from_date" class="filter-control" value="<?= e($fromDate ?? '') ?>" title="From Date">
            <input type="date" name="to_date" class="filter-control" value="<?= e($toDate ?? '') ?>" title="To Date">

            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <?php if ($search !== '' || $status !== 'all' || $method !== 'all' || $fromDate || $toDate): ?>
                <a href="<?= get_base_url() ?>/pages/records.php" class="btn btn-secondary btn-sm" title="Clear Filters">Reset</a>
            <?php endif; ?>
        </div>

        <div style="display: flex; gap: 8px;">
            <a href="<?= get_base_url() ?>/actions/export-records.php<?= build_filter_url() ?>" class="btn btn-secondary btn-sm">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Export CSV</span>
            </a>
            <a href="<?= get_base_url() ?>/pages/add-record.php" class="btn btn-primary btn-sm">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>+ Add Record</span>
            </a>
        </div>
    </form>
</div>

<!-- Aggregates Pulse Banner -->
<div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 20px;">
    <div class="kpi-card kpi-sales" style="padding: 14px 20px;">
        <div class="kpi-content">
            <span class="kpi-label">Filtered Sales Total</span>
            <span class="kpi-value" style="font-size: 1.35rem;"><?= format_currency($aggregates['total_sales'], $currency) ?></span>
        </div>
    </div>
    <div class="kpi-card kpi-profit" style="padding: 14px 20px;">
        <div class="kpi-content">
            <span class="kpi-label">Filtered Net Profit</span>
            <span class="kpi-value" style="font-size: 1.35rem;"><?= format_currency($aggregates['total_profit'], $currency) ?></span>
        </div>
    </div>
    <div class="kpi-card kpi-customers" style="padding: 14px 20px;">
        <div class="kpi-content">
            <span class="kpi-label">Amount Collected</span>
            <span class="kpi-value" style="font-size: 1.35rem; color: #059669;"><?= format_currency($aggregates['total_paid'], $currency) ?></span>
        </div>
    </div>
</div>

<!-- Main Table Card -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>
                        <a href="<?= build_filter_url(['sort' => 'invoice', 'direction' => $sort === 'invoice' && $direction === 'asc' ? 'desc' : 'asc']) ?>" class="sortable">
                            Invoice <span class="sort-icon"><?= $sort === 'invoice' ? ($direction === 'asc' ? '▲' : '▼') : '↕' ?></span>
                        </a>
                    </th>
                    <th>
                        <a href="<?= build_filter_url(['sort' => 'date', 'direction' => $sort === 'date' && $direction === 'asc' ? 'desc' : 'asc']) ?>" class="sortable">
                            Date <span class="sort-icon"><?= $sort === 'date' ? ($direction === 'asc' ? '▲' : '▼') : '↕' ?></span>
                        </a>
                    </th>
                    <th>
                        <a href="<?= build_filter_url(['sort' => 'customer', 'direction' => $sort === 'customer' && $direction === 'asc' ? 'desc' : 'asc']) ?>" class="sortable">
                            Customer <span class="sort-icon"><?= $sort === 'customer' ? ($direction === 'asc' ? '▲' : '▼') : '↕' ?></span>
                        </a>
                    </th>
                    <th>Product / Service</th>
                    <th class="cell-numeric">
                        <a href="<?= build_filter_url(['sort' => 'amount', 'direction' => $sort === 'amount' && $direction === 'asc' ? 'desc' : 'asc']) ?>" class="sortable">
                            Sales Amount <span class="sort-icon"><?= $sort === 'amount' ? ($direction === 'asc' ? '▲' : '▼') : '↕' ?></span>
                        </a>
                    </th>
                    <th class="cell-numeric">Profit</th>
                    <th>Status</th>
                    <th>Method</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                </div>
                                <h3 class="empty-state-title">No transactions found</h3>
                                <p class="empty-state-desc">Try modifying your filter parameters or create a new transaction record.</p>
                                <a href="<?= get_base_url() ?>/pages/add-record.php" class="btn btn-primary btn-sm">+ Add New Record</a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td class="cell-bold">
                                <button type="button" class="btn-link btn-view-txn" data-id="<?= $txn['id'] ?>" style="background:none; border:none; color:var(--primary); font-weight:700; cursor:pointer; font-family:inherit; font-size:inherit;">
                                    <?= e($txn['invoice_no']) ?>
                                </button>
                            </td>
                            <td class="cell-muted"><?= format_date($txn['transaction_date']) ?></td>
                            <td>
                                <a href="<?= get_base_url() ?>/pages/customer-details.php?id=<?= $txn['customer_id'] ?>" style="font-weight: 600; color: var(--text-primary);">
                                    <?= e($txn['customer_name']) ?>
                                </a>
                                <div class="cell-muted"><?= e($txn['customer_phone']) ?></div>
                            </td>
                            <td>
                                <div><?= e($txn['product_service']) ?></div>
                                <div class="cell-muted">Qty: <?= (float)$txn['quantity'] ?></div>
                            </td>
                            <td class="cell-numeric cell-bold"><?= format_currency($txn['sales_amount'], $currency) ?></td>
                            <td class="cell-numeric" style="color: var(--success-text); font-weight: 600;">
                                <?= format_currency($txn['profit_amount'], $currency) ?>
                            </td>
                            <td><?= status_badge_html($txn['payment_status']) ?></td>
                            <td class="cell-muted"><?= e($txn['payment_method']) ?></td>
                            <td style="text-align: center;">
                                <div class="table-actions">
                                    <!-- View Details Modal Button -->
                                    <button type="button" class="btn-icon-action btn-view-txn" data-id="<?= $txn['id'] ?>" title="View Transaction Details">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                    
                                    <!-- Edit Record Link -->
                                    <a href="<?= get_base_url() ?>/pages/edit-record.php?id=<?= $txn['id'] ?>" class="btn-icon-action" title="Edit Transaction">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                                    </a>

                                    <!-- Archive Button -->
                                    <button type="button" class="btn-icon-action action-delete btn-archive-txn" data-id="<?= $txn['id'] ?>" data-invoice="<?= e($txn['invoice_no']) ?>" title="Archive Record">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination-wrapper">
            <span class="pagination-info">
                Showing Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRecords ?> total records)
            </span>
            <div class="pagination-controls">
                <a href="<?= build_filter_url(['page' => 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&laquo;</a>
                <a href="<?= build_filter_url(['page' => $page - 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&lsaquo;</a>

                <?php 
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                for ($p = $startPage; $p <= $endPage; $p++):
                ?>
                    <a href="<?= build_filter_url(['page' => $p]) ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>

                <a href="<?= build_filter_url(['page' => $page + 1]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&rsaquo;</a>
                <a href="<?= build_filter_url(['page' => $totalPages]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&raquo;</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: View Transaction Details -->
<div class="modal-overlay" id="viewTxnModal">
    <div class="modal-dialog" style="max-width: 600px;">
        <div class="modal-header">
            <h3 class="modal-title">Transaction Details</h3>
            <button type="button" class="modal-close-btn">&times;</button>
        </div>
        <div class="modal-body" id="viewTxnContent">
            <!-- Populated asynchronously via records.js -->
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('viewTxnModal')">Close</button>
        </div>
    </div>
</div>

<!-- Modal: Archive Transaction Confirmation -->
<div class="modal-overlay" id="deleteConfirmModal">
    <div class="modal-dialog" style="max-width: 440px;">
        <div class="modal-header">
            <h3 class="modal-title" style="color: var(--danger);">Archive Transaction</h3>
            <button type="button" class="modal-close-btn">&times;</button>
        </div>
        <form action="<?= get_base_url() ?>/actions/delete-record.php" method="POST" id="deleteRecordForm">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="deleteRecordId" value="">
            <div class="modal-body">
                <p style="font-size: 0.92rem; color: var(--text-primary); margin-bottom: 8px;">
                    Are you sure you want to archive transaction <strong id="deleteInvoiceNo">INV-XXXX</strong>?
                </p>
                <p style="font-size: 0.82rem; color: var(--text-muted);">
                    This will remove the transaction from active view, but all historical records and financial integrity will be retained.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteConfirmModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Archive</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.BASE_URL = <?= json_encode(get_base_url()) ?>;
    window.APP_CURRENCY = <?= json_encode($currency) ?>;
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
