<?php
/**
 * Page: Add Transaction Record
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Repositories\CustomerRepository;

AuthMiddleware::requireLogin();

$customerRepo = new CustomerRepository();
$customers = $customerRepo->search('', 1000);

// Retrieve preserved form data and validation errors from session if any
$formData = $_SESSION['form_data'] ?? [];
$formErrors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['form_data']);
unset($_SESSION['form_errors']);

$currency = get_setting('currency_symbol', DEFAULT_CURRENCY_SYMBOL);
$defaultDate = $formData['transaction_date'] ?? date('Y-m-d');
$preselectedCustomerId = (int)($formData['customer_id'] ?? ($_GET['customer_id'] ?? 0));
$isNewCustomerChecked = !empty($formData['create_new_customer']);

$pageTitle = 'Add New Transaction Record';
$pageHeading = 'Add Transaction Record';
$pageSubtitle = 'Create a new customer sale, invoice, and payment receipt';

include INCLUDES_PATH . '/header.php';
?>

<div class="form-card" style="max-width: 960px; margin: 0 auto;">
    <form action="<?= get_base_url() ?>/actions/save-record.php" method="POST" id="addRecordForm" novalidate>
        <?= csrf_field() ?>

        <!-- SECTION 1: Transaction Date & Customer Details -->
        <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span>1. Customer &amp; Date</span>
        </h3>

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
                    value="<?= e($defaultDate) ?>"
                    required
                >
                <?php if (!empty($formErrors['transaction_date'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['transaction_date']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Customer Selection or Create Toggle -->
            <div class="form-group" id="existingCustomerGroup" style="<?= $isNewCustomerChecked ? 'display: none;' : '' ?>">
                <label for="customer_id" class="form-label">
                    Select Customer <span class="required-star">*</span>
                </label>
                <select 
                    id="customer_id" 
                    name="customer_id" 
                    class="form-control <?= !empty($formErrors['customer_id']) ? 'is-invalid' : '' ?>"
                >
                    <option value="">-- Choose Existing Client --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $preselectedCustomerId === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?> (<?= e($c['phone']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($formErrors['customer_id'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['customer_id']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Toggle for Inline New Customer -->
        <div class="toggle-group">
            <label class="toggle-switch">
                <input type="checkbox" id="toggleNewCustomer" name="create_new_customer" value="1" <?= $isNewCustomerChecked ? 'checked' : '' ?>>
                <span class="slider"></span>
            </label>
            <span class="toggle-label">+ Create New Customer for this transaction</span>
        </div>

        <!-- Inline New Customer Fields -->
        <div id="newCustomerFields" style="<?= $isNewCustomerChecked ? 'display: block;' : 'display: none;' ?> background: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; margin-bottom: 24px;">
            <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--primary); margin-bottom: 14px;">New Customer Information</h4>
            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label">Customer Name <span class="required-star">*</span></label>
                    <input 
                        type="text" 
                        name="new_customer_name" 
                        id="new_customer_name" 
                        class="form-control <?= !empty($formErrors['new_customer_name']) ? 'is-invalid' : '' ?>" 
                        value="<?= e($formData['new_customer_name'] ?? '') ?>" 
                        placeholder="e.g. Ramesh Kumar"
                    >
                    <?php if (!empty($formErrors['new_customer_name'])): ?>
                        <div class="invalid-feedback"><?= e($formErrors['new_customer_name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number <span class="required-star">*</span></label>
                    <input 
                        type="tel" 
                        name="new_customer_phone" 
                        id="new_customer_phone" 
                        class="form-control <?= !empty($formErrors['new_customer_phone']) ? 'is-invalid' : '' ?>" 
                        value="<?= e($formData['new_customer_phone'] ?? '') ?>" 
                        placeholder="+91 98765 43210"
                    >
                    <?php if (!empty($formErrors['new_customer_phone'])): ?>
                        <div class="invalid-feedback"><?= e($formErrors['new_customer_phone']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address (Optional)</label>
                    <input 
                        type="email" 
                        name="new_customer_email" 
                        id="new_customer_email" 
                        class="form-control <?= !empty($formErrors['new_customer_email']) ? 'is-invalid' : '' ?>" 
                        value="<?= e($formData['new_customer_email'] ?? '') ?>" 
                        placeholder="client@example.com"
                    >
                    <?php if (!empty($formErrors['new_customer_email'])): ?>
                        <div class="invalid-feedback"><?= e($formErrors['new_customer_email']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Billing Address / Notes</label>
                <input 
                    type="text" 
                    name="new_customer_address" 
                    class="form-control" 
                    value="<?= e($formData['new_customer_address'] ?? '') ?>" 
                    placeholder="Street, City, Postal Code"
                >
            </div>
        </div>

        <!-- SECTION 2: Product & Financial Amounts -->
        <h3 style="font-size: 1.1rem; font-weight: 700; margin: 28px 0 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            <span>2. Product &amp; Financial Figures</span>
        </h3>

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
                    value="<?= e($formData['product_service'] ?? '') ?>"
                    placeholder="e.g. Annual IT Support Contract, Consulting Retainer..."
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
                    class="form-control <?= !empty($formErrors['quantity']) ? 'is-invalid' : '' ?>"
                    value="<?= e($formData['quantity'] ?? '1') ?>"
                    required
                >
                <?php if (!empty($formErrors['quantity'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['quantity']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="sales_amount" class="form-label">
                    Total Sales Amount (<?= $currency ?>) <span class="required-star">*</span>
                </label>
                <input 
                    type="number" 
                    step="1" 
                    min="0" 
                    id="sales_amount" 
                    name="sales_amount" 
                    class="form-control <?= !empty($formErrors['sales_amount']) ? 'is-invalid' : '' ?>"
                    value="<?= e($formData['sales_amount'] ?? '') ?>"
                    placeholder="0"
                    required
                >
                <?php if (!empty($formErrors['sales_amount'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['sales_amount']) ?></div>
                <?php endif; ?>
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
                    class="form-control <?= !empty($formErrors['cost_amount']) ? 'is-invalid' : '' ?>"
                    value="<?= e($formData['cost_amount'] ?? '0') ?>"
                    placeholder="0"
                >
                <span class="form-text">Direct costs to fulfill this order</span>
                <?php if (!empty($formErrors['cost_amount'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['cost_amount']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="profit_amount" class="form-label">
                    Net Profit / Margin (<?= $currency ?>)
                </label>
                <input 
                    type="number" 
                    step="1" 
                    id="profit_amount" 
                    name="profit_amount" 
                    class="form-control"
                    value="<?= e($formData['profit_amount'] ?? '') ?>"
                    placeholder="Auto calculated"
                >
                <span class="form-text">Auto-computed (Sales - Cost)</span>
            </div>
        </div>

        <!-- Realtime Calculation Preview Widget -->
        <div class="calc-preview-card" id="calcPreviewCard">
            <div class="calc-stat">
                <span class="calc-label">Total Revenue</span>
                <span class="calc-val" id="previewSales"><?= $currency ?> 0.00</span>
            </div>
            <div class="calc-stat">
                <span class="calc-label">Total Cost</span>
                <span class="calc-val" id="previewCost"><?= $currency ?> 0.00</span>
            </div>
            <div class="calc-stat">
                <span class="calc-label">Net Profit</span>
                <span class="calc-val calc-profit" id="previewProfit"><?= $currency ?> 0.00</span>
            </div>
            <div class="calc-stat">
                <span class="calc-label">Profit Margin</span>
                <span class="calc-val" id="previewMargin">0%</span>
            </div>
        </div>

        <!-- SECTION 3: Payment Details -->
        <h3 style="font-size: 1.1rem; font-weight: 700; margin: 28px 0 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            <span>3. Payment Status &amp; Method</span>
        </h3>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="payment_status" class="form-label">
                    Payment Status <span class="required-star">*</span>
                </label>
                <select 
                    id="payment_status" 
                    name="payment_status" 
                    class="form-control <?= !empty($formErrors['payment_status']) ? 'is-invalid' : '' ?>"
                    required
                >
                    <option value="Paid" <?= ($formData['payment_status'] ?? 'Paid') === 'Paid' ? 'selected' : '' ?>>Paid (Fully Settled)</option>
                    <option value="Partial" <?= ($formData['payment_status'] ?? '') === 'Partial' ? 'selected' : '' ?>>Partial (Advance Received)</option>
                    <option value="Pending" <?= ($formData['payment_status'] ?? '') === 'Pending' ? 'selected' : '' ?>>Pending (Unpaid)</option>
                </select>
                <?php if (!empty($formErrors['payment_status'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['payment_status']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group" id="paidAmountGroup" style="<?= ($formData['payment_status'] ?? 'Paid') === 'Partial' ? 'display: flex;' : 'display: none;' ?>">
                <label for="paid_amount" class="form-label">
                    Amount Received So Far (<?= $currency ?>) <span class="required-star">*</span>
                </label>
                <input 
                    type="number" 
                    step="1" 
                    min="0" 
                    id="paid_amount" 
                    name="paid_amount" 
                    class="form-control <?= !empty($formErrors['paid_amount']) ? 'is-invalid' : '' ?>"
                    value="<?= e($formData['paid_amount'] ?? '') ?>"
                    placeholder="0"
                >
                <span class="form-text" id="remainingBalanceText">Balance due: <?= $currency ?> 0.00</span>
                <?php if (!empty($formErrors['paid_amount'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['paid_amount']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="payment_method" class="form-label">
                    Payment Method <span class="required-star">*</span>
                </label>
                <select 
                    id="payment_method" 
                    name="payment_method" 
                    class="form-control <?= !empty($formErrors['payment_method']) ? 'is-invalid' : '' ?>"
                    required
                >
                    <?php foreach (PAYMENT_METHODS as $key => $name): ?>
                        <option value="<?= $key ?>" <?= ($formData['payment_method'] ?? 'Bank Transfer') === $key ? 'selected' : '' ?>>
                            <?= e($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($formErrors['payment_method'])): ?>
                    <div class="invalid-feedback"><?= e($formErrors['payment_method']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="payment_reference" class="form-label">
                    Reference / Transaction ID
                </label>
                <input 
                    type="text" 
                    id="payment_reference" 
                    name="payment_reference" 
                    class="form-control"
                    value="<?= e($formData['payment_reference'] ?? '') ?>"
                    placeholder="UPI / Cheque / NEFT UTR"
                >
            </div>
        </div>

        <div class="form-group">
            <label for="notes" class="form-label">Transaction Notes / Scope Terms</label>
            <textarea 
                id="notes" 
                name="notes" 
                rows="3" 
                class="form-control" 
                placeholder="Deliverables, milestones, warranty, or payment timeline notes..."
            ><?= e($formData['notes'] ?? '') ?></textarea>
        </div>

        <!-- Form Actions -->
        <div class="form-actions">
            <a href="<?= get_base_url() ?>/pages/records.php" class="btn btn-secondary">Cancel</a>
            <button type="reset" class="btn btn-secondary" id="resetBtn">Reset</button>
            <button type="submit" class="btn btn-primary" id="saveRecordBtn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <span>Save Transaction</span>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const currency = <?= json_encode($currency) ?>;
    const toggleNewCustomer = document.getElementById('toggleNewCustomer');
    const existingGroup = document.getElementById('existingCustomerGroup');
    const newFields = document.getElementById('newCustomerFields');

    const salesInput = document.getElementById('sales_amount');
    const costInput = document.getElementById('cost_amount');
    const profitInput = document.getElementById('profit_amount');
    const statusSelect = document.getElementById('payment_status');
    const paidGroup = document.getElementById('paidAmountGroup');
    const paidInput = document.getElementById('paid_amount');
    const balanceText = document.getElementById('remainingBalanceText');

    const previewSales = document.getElementById('previewSales');
    const previewCost = document.getElementById('previewCost');
    const previewProfit = document.getElementById('previewProfit');
    const previewMargin = document.getElementById('previewMargin');

    // Toggle customer mode
    toggleNewCustomer.addEventListener('change', function () {
        if (this.checked) {
            existingGroup.style.display = 'none';
            newFields.style.display = 'block';
        } else {
            existingGroup.style.display = 'block';
            newFields.style.display = 'none';
        }
    });

    // Toggle payment status partial
    statusSelect.addEventListener('change', function () {
        if (this.value === 'Partial') {
            paidGroup.style.display = 'flex';
        } else {
            paidGroup.style.display = 'none';
        }
        recalc();
    });

    // Realtime calculation
    function recalc() {
        const sales = parseFloat(salesInput.value) || 0;
        const cost = parseFloat(costInput.value) || 0;
        const profit = sales - cost;
        const margin = sales > 0 ? ((profit / sales) * 100).toFixed(1) : 0;

        profitInput.value = Number.isInteger(profit) ? String(profit) : profit.toFixed(2);
        previewSales.textContent = currency + ' ' + sales.toLocaleString(undefined, {minimumFractionDigits: 2});
        previewCost.textContent = currency + ' ' + cost.toLocaleString(undefined, {minimumFractionDigits: 2});
        previewProfit.textContent = currency + ' ' + profit.toLocaleString(undefined, {minimumFractionDigits: 2});
        previewMargin.textContent = margin + '%';

        if (statusSelect.value === 'Partial') {
            const paid = parseFloat(paidInput.value) || 0;
            const remaining = Math.max(0, sales - paid);
            balanceText.textContent = 'Balance due: ' + currency + ' ' + remaining.toFixed(2);
        }
    }

    salesInput.addEventListener('input', recalc);
    costInput.addEventListener('input', recalc);
    paidInput.addEventListener('input', recalc);

    recalc();
});
</script>

<?php include INCLUDES_PATH . '/footer.php'; ?>
