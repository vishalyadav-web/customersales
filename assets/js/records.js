/**
 * SalesPulse — Records / Transactions Management Script
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Delete / Archive Transaction Confirmation Modal
    const deleteModal = document.getElementById('deleteConfirmModal');
    const deleteInvoiceSpan = document.getElementById('deleteInvoiceNo');
    const deleteForm = document.getElementById('deleteRecordForm');
    const deleteIdInput = document.getElementById('deleteRecordId');

    document.querySelectorAll('.btn-archive-txn').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const invoice = this.getAttribute('data-invoice');

            if (deleteInvoiceSpan) deleteInvoiceSpan.textContent = invoice;
            if (deleteIdInput) deleteIdInput.value = id;

            window.openModal('deleteConfirmModal');
        });
    });

    // 2. View Transaction Details Modal
    const viewModal = document.getElementById('viewTxnModal');
    const viewContent = document.getElementById('viewTxnContent');

    document.querySelectorAll('.btn-view-txn').forEach(btn => {
        btn.addEventListener('click', async function () {
            const id = this.getAttribute('data-id');
            if (!viewModal || !viewContent) return;

            viewContent.innerHTML = `
                <div style="text-align:center; padding: 40px 0;">
                    <div class="empty-state-icon" style="margin: 0 auto 12px;">⌛</div>
                    <p style="color: var(--text-muted);">Loading transaction details...</p>
                </div>
            `;
            window.openModal('viewTxnModal');

            try {
                const res = await apiFetch(`${window.BASE_URL || ''}/api/records.php?id=${id}`);
                if (!res.success || !res.data) {
                    viewContent.innerHTML = `<div class="alert alert-error"><span class="alert-text">Failed to load transaction data.</span></div>`;
                    return;
                }

                const txn = res.data;
                const currency = window.APP_CURRENCY || '₹';

                let paymentsHtml = '';
                if (txn.payments && txn.payments.length > 0) {
                    paymentsHtml = `
                        <div style="margin-top: 20px;">
                            <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 10px;">Payment Ledger History</h4>
                            <table class="data-table" style="font-size: 0.85rem;">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th class="cell-numeric">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${txn.payments.map(p => `
                                        <tr>
                                            <td>${p.payment_date}</td>
                                            <td>${p.payment_method}</td>
                                            <td>${p.reference_no || '—'}</td>
                                            <td class="cell-numeric cell-bold">${currency} ${Number(p.amount).toFixed(2)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    `;
                }

                viewContent.innerHTML = `
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 16px;">
                        <div>
                            <span style="font-size: 0.8rem; font-weight: 700; color: var(--primary); text-transform: uppercase;">Invoice</span>
                            <h3 style="font-size: 1.4rem; font-weight: 800;">${txn.invoice_no}</h3>
                            <span style="font-size: 0.85rem; color: var(--text-muted);">Date: ${txn.transaction_date}</span>
                        </div>
                        <div>
                            <span class="badge ${txn.payment_status === 'Paid' ? 'badge-paid' : (txn.payment_status === 'Partial' ? 'badge-partial' : 'badge-pending')}">
                                ${txn.payment_status}
                            </span>
                        </div>
                    </div>

                    <div class="form-grid-2" style="margin-bottom: 16px;">
                        <div>
                            <label style="font-size: 0.78rem; text-transform:uppercase; color: var(--text-muted); font-weight: 700;">Customer</label>
                            <p style="font-weight: 600; font-size: 1rem;">${txn.customer_name}</p>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">${txn.customer_phone}</p>
                            ${txn.customer_email ? `<p style="font-size: 0.85rem; color: var(--text-muted);">${txn.customer_email}</p>` : ''}
                        </div>
                        <div>
                            <label style="font-size: 0.78rem; text-transform:uppercase; color: var(--text-muted); font-weight: 700;">Product / Service</label>
                            <p style="font-weight: 600; font-size: 1rem;">${txn.product_service}</p>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Quantity: ${txn.quantity} &bull; Method: ${txn.payment_method}</p>
                        </div>
                    </div>

                    <div class="calc-preview-card" style="margin: 16px 0;">
                        <div class="calc-stat">
                            <span class="calc-label">Total Amount</span>
                            <span class="calc-val">${currency} ${Number(txn.sales_amount).toFixed(2)}</span>
                        </div>
                        <div class="calc-stat">
                            <span class="calc-label">Paid Amount</span>
                            <span class="calc-val" style="color: var(--success-text);">${currency} ${Number(txn.paid_amount).toFixed(2)}</span>
                        </div>
                        <div class="calc-stat">
                            <span class="calc-label">Balance Due</span>
                            <span class="calc-val" style="color: ${txn.remaining_balance > 0 ? 'var(--danger-text)' : 'var(--text-muted)'};">${currency} ${Number(txn.remaining_balance).toFixed(2)}</span>
                        </div>
                    </div>

                    ${txn.notes ? `
                        <div style="background-color: var(--bg-app); padding: 12px 16px; border-radius: var(--radius-md); margin-top: 14px;">
                            <span style="font-size: 0.78rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Notes</span>
                            <p style="font-size: 0.88rem; margin-top: 4px;">${txn.notes}</p>
                        </div>
                    ` : ''}

                    ${paymentsHtml}
                `;
            } catch (err) {
                viewContent.innerHTML = `<div class="alert alert-error"><span class="alert-text">Error loading transaction details.</span></div>`;
            }
        });
    });
});
