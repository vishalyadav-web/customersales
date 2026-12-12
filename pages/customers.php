<?php
/**
 * Page: Customer Directory & Management
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\CustomerService;

AuthMiddleware::requireLogin();

$service = new CustomerService();

$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? 'all');
$sort = $_GET['sort'] ?? 'created_at';
$direction = $_GET['direction'] ?? 'desc';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 15)));

$result = $service->listCustomers([
    'search'    => $search,
    'status'    => $status,
    'sort'      => $sort,
    'direction' => $direction,
    'page'      => $page,
    'per_page'  => $perPage,
]);

$customers = $result['data'];
$totalRecords = $result['total'];
$totalPages = $result['total_pages'];

$currency = get_setting('currency_symbol', DEFAULT_CURRENCY_SYMBOL);
$pageTitle = 'Customer Directory';
$pageHeading = 'Customer Directory';
$pageSubtitle = "Managing {$totalRecords} total clients";
$pageScript = 'customers';

function build_customer_url(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    return '?' . http_build_query($params);
}

include INCLUDES_PATH . '/header.php';
?>

<!-- Filter & Actions Bar -->
<div class="card" style="margin-bottom: 20px;">
    <form action="" method="GET" class="table-toolbar">
        <div class="table-filters">
            <input 
                type="text" 
                name="search" 
                class="filter-control" 
                placeholder="Search name, phone, or email..." 
                value="<?= e($search) ?>" 
                style="min-width: 260px;"
            >

            <select name="status" class="filter-control">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active Only</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Deactivated</option>
            </select>

            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <?php if ($search !== '' || $status !== 'all'): ?>
                <a href="<?= get_base_url() ?>/pages/customers.php" class="btn btn-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </div>

        <button type="button" class="btn btn-primary btn-sm" id="btnOpenAddCustomer">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>+ Add Customer</span>
        </button>
    </form>
</div>

<!-- Customers Table Card -->
<div class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>
                        <a href="<?= build_customer_url(['sort' => 'name', 'direction' => $sort === 'name' && $direction === 'asc' ? 'desc' : 'asc']) ?>" class="sortable">
                            Client Name <span class="sort-icon"><?= $sort === 'name' ? ($direction === 'asc' ? '▲' : '▼') : '↕' ?></span>
                        </a>
                    </th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th class="cell-numeric">
                        <a href="<?= build_customer_url(['sort' => 'transactions', 'direction' => $sort === 'transactions' && $direction === 'asc' ? 'desc' : 'asc']) ?>" class="sortable">
                            Orders <span class="sort-icon"><?= $sort === 'transactions' ? ($direction === 'asc' ? '▲' : '▼') : '↕' ?></span>
                        </a>
                    </th>
                    <th class="cell-numeric">
                        <a href="<?= build_customer_url(['sort' => 'total_sales', 'direction' => $sort === 'total_sales' && $direction === 'asc' ? 'desc' : 'asc']) ?>" class="sortable">
                            Lifetime Sales <span class="sort-icon"><?= $sort === 'total_sales' ? ($direction === 'asc' ? '▲' : '▼') : '↕' ?></span>
                        </a>
                    </th>
                    <th>Last Order</th>
                    <th>Status</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                </div>
                                <h3 class="empty-state-title">No customers found</h3>
                                <p class="empty-state-desc">Start building your client database by adding your first customer.</p>
                                <button type="button" class="btn btn-primary btn-sm" onclick="openModal('customerModal')">+ Add First Customer</button>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="user-avatar-sm"><?= strtoupper(substr($c['name'], 0, 1)) ?></div>
                                    <div>
                                        <a href="<?= get_base_url() ?>/pages/customer-details.php?id=<?= $c['id'] ?>" style="font-weight: 700; color: var(--text-primary);">
                                            <?= e($c['name']) ?>
                                        </a>
                                        <?php if (!empty($c['address'])): ?>
                                            <div class="cell-muted"><?= e($c['address']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($c['phone']) ?></td>
                            <td class="cell-muted"><?= e($c['email'] ?? '—') ?></td>
                            <td class="cell-numeric cell-bold"><?= number_format($c['total_transactions']) ?></td>
                            <td class="cell-numeric cell-bold" style="color: var(--primary);">
                                <?= format_currency($c['total_sales'], $currency) ?>
                            </td>
                            <td class="cell-muted"><?= format_date($c['last_transaction_date']) ?></td>
                            <td>
                                <?php if (!empty($c['is_active'])): ?>
                                    <span class="badge badge-paid">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Deactivated</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <div class="table-actions">
                                    <!-- View Profile & History -->
                                    <a href="<?= get_base_url() ?>/pages/customer-details.php?id=<?= $c['id'] ?>" class="btn-icon-action" title="View Customer Profile & History">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>

                                    <!-- Edit Customer Modal Trigger -->
                                    <button 
                                        type="button" 
                                        class="btn-icon-action btn-edit-customer" 
                                        data-id="<?= $c['id'] ?>"
                                        data-name="<?= e($c['name']) ?>"
                                        data-phone="<?= e($c['phone']) ?>"
                                        data-email="<?= e($c['email'] ?? '') ?>"
                                        data-address="<?= e($c['address'] ?? '') ?>"
                                        data-notes="<?= e($c['notes'] ?? '') ?>"
                                        data-status="<?= $c['is_active'] ?>"
                                        title="Edit Customer"
                                    >
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                                    </button>

                                    <!-- Add Transaction Quick Link -->
                                    <a href="<?= get_base_url() ?>/pages/add-record.php?customer_id=<?= $c['id'] ?>" class="btn-icon-action" title="Create Transaction for this Customer">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    </a>

                                    <!-- Deactivate / Delete Customer -->
                                    <?php if (!empty($c['is_active'])): ?>
                                        <button 
                                            type="button" 
                                            class="btn-icon-action action-delete btn-delete-customer" 
                                            data-id="<?= $c['id'] ?>" 
                                            data-name="<?= e($c['name']) ?>"
                                            title="Deactivate Customer"
                                        >
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination-wrapper">
            <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRecords ?> customers)</span>
            <div class="pagination-controls">
                <a href="<?= build_customer_url(['page' => 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&laquo;</a>
                <a href="<?= build_customer_url(['page' => $page - 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">&lsaquo;</a>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <a href="<?= build_customer_url(['page' => $p]) ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <a href="<?= build_customer_url(['page' => $page + 1]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&rsaquo;</a>
                <a href="<?= build_customer_url(['page' => $totalPages]) ?>" class="page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">&raquo;</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Add / Edit Customer -->
<div class="modal-overlay" id="customerModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" id="customerModalTitle">Add New Customer</h3>
            <button type="button" class="modal-close-btn">&times;</button>
        </div>
        <form action="<?= get_base_url() ?>/actions/save-customer.php" method="POST" id="customerForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="customerFormAction" value="save-customer">
            <input type="hidden" name="id" id="customerIdInput" value="">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Full Name <span class="required-star">*</span></label>
                    <input type="text" name="name" id="custName" class="form-control" required placeholder="e.g. Ananya Sen">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">Phone Number <span class="required-star">*</span></label>
                        <input type="tel" name="phone" id="custPhone" class="form-control" required placeholder="+91 98450 67890">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" id="custEmail" class="form-control" placeholder="client@example.com">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Billing Address</label>
                    <input type="text" name="address" id="custAddress" class="form-control" placeholder="Address, City, State">
                </div>

                <div class="form-group">
                    <label class="form-label">Account Notes / Preferences</label>
                    <textarea name="notes" id="custNotes" class="form-control" rows="2" placeholder="Payment terms, key contacts, or specific requirements..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Account Status</label>
                    <select name="is_active" id="custActive" class="form-control">
                        <option value="1">Active</option>
                        <option value="0">Deactivated</option>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('customerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveCustomerBtn">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Deactivate Customer Confirmation -->
<div class="modal-overlay" id="deleteCustomerModal">
    <div class="modal-dialog" style="max-width: 440px;">
        <div class="modal-header">
            <h3 class="modal-title" style="color: var(--danger);">Deactivate Customer</h3>
            <button type="button" class="modal-close-btn">&times;</button>
        </div>
        <form action="<?= get_base_url() ?>/actions/delete-customer.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="deleteCustomerId" value="">
            <div class="modal-body">
                <p style="font-size: 0.95rem; margin-bottom: 8px;">
                    Are you sure you want to deactivate <strong id="deleteCustomerName">Customer</strong>?
                </p>
                <p style="font-size: 0.82rem; color: var(--text-muted);">
                    All existing transactions, payments, and invoice histories will remain permanently intact.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteCustomerModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Confirm Deactivate</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Update form action on submit depending on add vs edit
    document.getElementById('customerForm').addEventListener('submit', function (e) {
        const id = document.getElementById('customerIdInput').value;
        if (id && parseInt(id) > 0) {
            this.action = '<?= get_base_url() ?>/actions/update-customer.php';
        } else {
            this.action = '<?= get_base_url() ?>/actions/save-customer.php';
        }
    });
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
