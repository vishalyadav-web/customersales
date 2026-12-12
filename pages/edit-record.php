<?php
/**
 * Page: Edit Transaction Record
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Repositories\CustomerRepository;
use App\Services\TransactionService;

AuthMiddleware::requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid transaction ID specified.');
    redirect('pages/records.php');
}

$service = new TransactionService();
$txn = $service->getTransaction($id);

if (!$txn) {
    set_flash('error', 'Transaction not found.');
    redirect('pages/records.php');
}

$customerRepo = new CustomerRepository();
$customers = $customerRepo->search('', 1000);

$formErrors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['form_errors']);

$currency = get_setting('currency_symbol', DEFAULT_CURRENCY_SYMBOL);
$pageTitle = 'Edit Transaction ' . $txn['invoice_no'];
$pageHeading = 'Edit Transaction Record';
$pageSubtitle = "Update invoice {$txn['invoice_no']} details";

include INCLUDES_PATH . '/header.php';
?>

<div class="form-card" style="max-width: 960px; margin: 0 auto;">
    <form action="<?= get_base_url() ?>/actions/update-record.php" method="POST" id="editRecordForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $txn['id'] ?>">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 14px;">
            <div>
                <span style="font-size: 0.8rem; font-weight:700; color:var(--primary); text-transform:uppercase;">Invoice Number</span>
                <h3 style="font-size: 1.4rem; font-weight: 800;"><?= e($txn['invoice_no']) ?></h3>
            </div>
            <div>
                <?= status_badge_html($txn['payment_status']) ?>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="transaction_date" class="form-label">
                    Transaction Date <span class="required-star">*</span>
                </label>
                <input 
                    type="date" 
                    id="transaction_date" 
                    name="transaction_date" 
                    class="form-control <?= !empty($formErrors['transaction_date']) ? 'is-invalid' : '' ?>"
                    value="<?= e($txn['transaction_date']) ?>"
                    required
                >
                <?php if (!empty($formErrors['transaction_date'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['transaction_date']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="customer_id" class="form-label">
                    Customer <span class="required-star">*</span>
                </label>
                <select 
                    id="customer_id" 
                    name="customer_id" 
                    class="form-control <?= !empty($formErrors['customer_id']) ? 'is-invalid' : '' ?>"
                    required
                >
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (int)$txn['customer_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?> (<?= e($c['phone']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($formErrors['customer_id'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['customer_id']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group" style="grid-column: span 2;">
                <label for="product_service" class="form-label">
                    Product / Service Description <span class="required-star">*</span>
                </label>
                <input 
                    type="text" 
                    id="product_service" 
                    name="product_service" 
                    class="form-control <?= !empty($formErrors['product_service']) ? 'is-invalid' : '' ?>"
                    value="<?= e($txn['product_service']) ?>"
                    required
                >
                <?php if (!empty($formErrors['product_service'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['product_service']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="quantity" class="form-label">
                    Quantity <span class="required-star">*</span>
                </label>
                <input 
                    type="number" 
                    step="1" 
                    min="1" 
                    id="quantity" 
                    name="quantity" 
                    class="form-control"
                    value="<?= e(format_input_number($txn['quantity'], '1')) ?>"
                    required
                >
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="sales_amount" class="form-label">
                    Sales Amount (<?= $currency ?>) <span class="required-star">*</span>
                </label>
                <input 
                    type="number" 
                    step="1" 
                    min="0" 
                    id="sales_amount" 
                    name="sales_amount" 
                    class="form-control"
                    value="<?= e(format_input_number($txn['sales_amount'])) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="cost_amount" class="form-label">
                    Cost / Expense (<?= $currency ?>)
                </label>
                <input 
                    type="number" 
                    step="1" 
                    min="0" 
                    id="cost_amount" 
                    name="cost_amount" 
                    class="form-control"
                    value="<?= e(format_input_number($txn['cost_amount'], '0')) ?>"
                >
            </div>

            <div class="form-group">
                <label for="profit_amount" class="form-label">
                    Net Profit (<?= $currency ?>)
                </label>
                <input 
                    type="number" 
                    step="1" 
                    id="profit_amount" 
                    name="profit_amount" 
                    class="form-control"
                    value="<?= e(format_input_number($txn['profit_amount'])) ?>"
                >
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="payment_status" class="form-label">
                    Payment Status <span class="required-star">*</span>
                </label>
                <select id="payment_status" name="payment_status" class="form-control" required>
                    <option value="Paid" <?= $txn['payment_status'] === 'Paid' ? 'selected' : '' ?>>Paid (Fully Settled)</option>
                    <option value="Partial" <?= $txn['payment_status'] === 'Partial' ? 'selected' : '' ?>>Partial (Advance Received)</option>
                    <option value="Pending" <?= $txn['payment_status'] === 'Pending' ? 'selected' : '' ?>>Pending (Unpaid)</option>
                </select>
            </div>

            <div class="form-group" id="paidAmountGroup" style="<?= $txn['payment_status'] === 'Partial' ? 'display: flex;' : 'display: none;' ?>">
                <label for="paid_amount" class="form-label">
                    Amount Received (<?= $currency ?>)
                </label>
                <input 
                    type="number" 
                    step="1" 
                    min="0" 
                    id="paid_amount" 
                    name="paid_amount" 
                    class="form-control"
                    value="<?= e(format_input_number($txn['paid_amount'], '0')) ?>"
                >
            </div>

            <div class="form-group">
                <label for="payment_method" class="form-label">
                    Payment Method <span class="required-star">*</span>
                </label>
                <select id="payment_method" name="payment_method" class="form-control" required>
                    <?php foreach (PAYMENT_METHODS as $key => $name): ?>
                        <option value="<?= $key ?>" <?= $txn['payment_method'] === $key ? 'selected' : '' ?>>
                            <?= e($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="notes" class="form-label">Transaction Notes</label>
            <textarea id="notes" name="notes" rows="3" class="form-control"><?= e($txn['notes'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <a href="<?= get_base_url() ?>/pages/records.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const statusSelect = document.getElementById('payment_status');
    const paidGroup = document.getElementById('paidAmountGroup');
    const salesInput = document.getElementById('sales_amount');
    const costInput = document.getElementById('cost_amount');
    const profitInput = document.getElementById('profit_amount');

    statusSelect.addEventListener('change', function () {
        paidGroup.style.display = this.value === 'Partial' ? 'flex' : 'none';
    });

    function recalc() {
        const sales = parseFloat(salesInput.value) || 0;
        const cost = parseFloat(costInput.value) || 0;
        const profit = sales - cost;
        profitInput.value = Number.isInteger(profit) ? String(profit) : profit.toFixed(2);
    }

    salesInput.addEventListener('input', recalc);
    costInput.addEventListener('input', recalc);
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
