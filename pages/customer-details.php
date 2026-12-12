<?php
/**
 * Page: Customer Profile & Transaction Ledger History
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\CustomerService;

AuthMiddleware::requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid customer specified.');
    redirect('pages/customers.php');
}

$service = new CustomerService();
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? 'all');
$fromDate = $_GET['from_date'] ?? null;
$toDate = $_GET['to_date'] ?? null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$data = $service->getCustomerDetailsWithHistory($id, [
    'search'    => $search,
    'status'    => $status,
    'from_date' => $fromDate,
    'to_date'   => $toDate,
    'page'      => $page,
    'per_page'  => $perPage,
]);

if (!$data) {
    set_flash('error', 'Customer not found.');
    redirect('pages/customers.php');
}

$customer = $data['customer'];
$txnResult = $data['transactions'];
$transactions = $txnResult['data'];
$totalTxns = $txnResult['total'];
$totalPages = $txnResult['total_pages'];

$currency = get_setting('currency_symbol', DEFAULT_CURRENCY_SYMBOL);
$pageTitle = $customer['name'] . ' — Customer Details';
$pageHeading = $customer['name'];
$pageSubtitle = "Customer Profile & Full Transaction Ledger";
$pageScript = 'records';

$outstandingBalance = max(0.00, (float)$customer['total_sales'] - (float)$customer['total_paid']);

function build_history_url(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    return '?' . http_build_query($params);
}

include INCLUDES_PATH . '/header.php';
?>

<div style="margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between;">
    <a href="<?= get_base_url() ?>/pages/customers.php" class="btn btn-secondary btn-sm">
        &larr; Back to Customers Directory
    </a>
    <div style="display: flex; gap: 8px;">
        <button 
            type="button" 
            class="btn btn-secondary btn-sm"
            onclick="openEditModal()"
        >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
            <span>Edit Profile</span>
        </button>
        <a href="<?= get_base_url() ?>/pages/add-record.php?customer_id=<?= $customer['id'] ?>" class="btn btn-primary btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>+ Add Transaction</span>
        </a>
    </div>
</div>

<!-- Customer Metrics Cards -->
<div class="kpi-grid">
    <div class="kpi-card kpi-sales">
        <div class="kpi-content">
            <span class="kpi-label">Lifetime Purchases</span>
            <span class="kpi-value"><?= format_currency($customer['total_sales'], $currency) ?></span>
            <span class="kpi-subtext">Across <?= $customer['total_transactions'] ?> total orders</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </div>
    </div>

    <div class="kpi-card kpi-profit">
        <div class="kpi-content">
            <span class="kpi-label">Cumulative Profit</span>
            <span class="kpi-value"><?= format_currency($customer['total_profit'], $currency) ?></span>
            <span class="kpi-subtext">Net margin generated</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
        </div>
    </div>

    <div class="kpi-card kpi-customers">
        <div class="kpi-content">
            <span class="kpi-label">Total Amount Paid</span>
            <span class="kpi-value" style="color: #059669;"><?= format_currency($customer['total_paid'], $currency) ?></span>
            <span class="kpi-subtext">Collected funds</span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
    </div>

    <div class="kpi-card kpi-txns">
        <div class="kpi-content">
            <span class="kpi-label">Outstanding Balance</span>
            <span class="kpi-value" style="color: <?= $outstandingBalance > 0 ? 'var(--danger)' : 'var(--text-muted)' ?>;">
                <?= format_currency($outstandingBalance, $currency) ?>
            </span>
            <span class="kpi-subtext">Last order: <?= format_date($customer['last_transaction_date']) ?></span>
        </div>
        <div class="kpi-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
    </div>
</div>

<!-- Customer Profile Details Overview -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2 class="card-title">Contact &amp; Account Details</h2>
        <span>
            Status: 
            <?php if (!empty($customer['is_active'])): ?>
                <span class="badge badge-paid">Active Client</span>
            <?php else: ?>
                <span class="badge badge-secondary">Deactivated</span>
            <?php endif; ?>
        </span>
    </div>
    <div class="card-body">
        <div class="form-grid-3">
            <div>
                <span style="font-size: 0.78rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Phone Number</span>
                <p style="font-size: 1rem; font-weight:600; margin-top:2px;"><?= e($customer['phone']) ?></p>
            </div>
            <div>
                <span style="font-size: 0.78rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Email Address</span>
                <p style="font-size: 1rem; font-weight:600; margin-top:2px;"><?= e($customer['email'] ?? 'Not provided') ?></p>
            </div>
            <div>
                <span style="font-size: 0.78rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Billing Address</span>
                <p style="font-size: 1rem; font-weight:600; margin-top:2px;"><?= e($customer['address'] ?? 'Not provided') ?></p>
            </div>
        </div>
        <?php if (!empty($customer['notes'])): ?>
            <div style="margin-top: 16px; padding: 12px 16px; background: var(--bg-app); border-radius: 8px; border: 1px solid var(--border-color);">
                <span style="font-size: 0.78rem; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Client Notes</span>
                <p style="font-size: 0.9rem; margin-top: 4px;"><?= e($customer['notes']) ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Customer Complete Transaction History Table -->
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Transaction History</h2>
            <span class="page-subtitle">All invoices, billing, and settlements recorded for <?= e($customer['name']) ?></span>
        </div>
        <a href="<?= get_base_url() ?>/actions/export-records.php?customer_id=<?= $customer['id'] ?>" class="btn btn-secondary btn-sm">
            Export Customer Ledger (CSV)
        </a>
    </div>

    <!-- Filter form -->
    <form action="" method="GET" class="table-toolbar">
        <input type="hidden" name="id" value="<?= $customer['id'] ?>">
        <div class="table-filters">
            <input 
                type="text" 
                name="search" 
                class="filter-control" 
                placeholder="Search invoice or product..." 
                value="<?= e($search) ?>"
            >
            <select name="status" class="filter-control">
                <option value="all">All Statuses</option>
                <option value="Paid" <?= $status === 'Paid' ? 'selected' : '' ?>>Paid</option>
                <option value="Partial" <?= $status === 'Partial' ? 'selected' : '' ?>>Partial</option>
                <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>Pending</option>
            </select>
            <input type="date" name="from_date" class="filter-control" value="<?= e($fromDate ?? '') ?>" title="From Date">
            <input type="date" name="to_date" class="filter-control" value="<?= e($toDate ?? '') ?>" title="To Date">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <?php if ($search !== '' || $status !== 'all' || $fromDate || $toDate): ?>
                <a href="<?= get_base_url() ?>/pages/customer-details.php?id=<?= $customer['id'] ?>" class="btn btn-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Product / Service</th>
                    <th>Qty</th>
                    <th class="cell-numeric">Sales Amount</th>
                    <th class="cell-numeric">Profit</th>
                    <th class="cell-numeric">Paid Amount</th>
                    <th>Status</th>
                    <th>Method</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="10">
                            <div class="empty-state">
                                <p class="empty-state-title">No transactions found for this customer</p>
                                <a href="<?= get_base_url() ?>/pages/add-record.php?customer_id=<?= $customer['id'] ?>" class="btn btn-primary btn-sm">+ Record Transaction</a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td class="cell-bold">
                                <button type="button" class="btn-link btn-view-txn" data-id="<?= $txn['id'] ?>" style="background:none; border:none; color:var(--primary); font-weight:700; cursor:pointer; font-family:inherit;">
                                    <?= e($txn['invoice_no']) ?>
                                </button>
                            </td>
                            <td class="cell-muted"><?= format_date($txn['transaction_date']) ?></td>
                            <td><?= e($txn['product_service']) ?></td>
                            <td><?= (float)$txn['quantity'] ?></td>
                            <td class="cell-numeric cell-bold"><?= format_currency($txn['sales_amount'], $currency) ?></td>
                            <td class="cell-numeric" style="color:var(--success-text); font-weight:600;"><?= format_currency($txn['profit_amount'], $currency) ?></td>
                            <td class="cell-numeric" style="color:#059669; font-weight:600;"><?= format_currency($txn['paid_amount'], $currency) ?></td>
                            <td><?= status_badge_html($txn['payment_status']) ?></td>
                            <td class="cell-muted"><?= e($txn['payment_method']) ?></td>
                            <td style="text-align:center;">
                                <div class="table-actions">
                                    <button type="button" class="btn-icon-action btn-view-txn" data-id="<?= $txn['id'] ?>" title="View Details">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                    <a href="<?= get_base_url() ?>/pages/edit-record.php?id=<?= $txn['id'] ?>" class="btn-icon-action" title="Edit">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- History Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination-wrapper">
            <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?></span>
            <div class="pagination-controls">
                <a href="<?= build_history_url(['page' => 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&laquo;</a>
                <a href="<?= build_history_url(['page' => $page - 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&lsaquo;</a>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <a href="<?= build_history_url(['page' => $p]) ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <a href="<?= build_history_url(['page' => $page + 1]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&rsaquo;</a>
                <a href="<?= build_history_url(['page' => $totalPages]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&raquo;</a>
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
        <div class="modal-body" id="viewTxnContent"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('viewTxnModal')">Close</button>
        </div>
    </div>
</div>

<!-- Modal: Edit Customer Profile -->
<div class="modal-overlay" id="editCustomerModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Edit Customer Profile</h3>
            <button type="button" class="modal-close-btn">&times;</button>
        </div>
        <form action="<?= get_base_url() ?>/actions/update-customer.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $customer['id'] ?>">
            <input type="hidden" name="return_to_detail" value="1">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name <span class="required-star">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= e($customer['name']) ?>" required>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Phone <span class="required-star">*</span></label>
                        <input type="tel" name="phone" class="form-control" value="<?= e($customer['phone']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= e($customer['email'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control" value="<?= e($customer['address'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"><?= e($customer['notes'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="is_active" class="form-control">
                        <option value="1" <?= !empty($customer['is_active']) ? 'selected' : '' ?>>Active</option>
                        <option value="0" <?= empty($customer['is_active']) ? 'selected' : '' ?>>Deactivated</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editCustomerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.BASE_URL = <?= json_encode(get_base_url()) ?>;
    window.APP_CURRENCY = <?= json_encode($currency) ?>;
    function openEditModal() {
        window.openModal('editCustomerModal');
    }
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
