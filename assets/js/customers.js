/**
 * SalesPulse — Customers Management Script
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Add Customer Modal
    const addBtn = document.getElementById('btnOpenAddCustomer');
    if (addBtn) {
        addBtn.addEventListener('click', () => {
            const form = document.getElementById('customerForm');
            if (form) form.reset();
            const modalTitle = document.getElementById('customerModalTitle');
            if (modalTitle) modalTitle.textContent = 'Add New Customer';
            const actionInput = document.getElementById('customerFormAction');
            if (actionInput) actionInput.value = 'save-customer';
            const idInput = document.getElementById('customerIdInput');
            if (idInput) idInput.value = '';

            window.openModal('customerModal');
        });
    }

    // 2. Edit Customer Modal
    document.querySelectorAll('.btn-edit-customer').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const phone = this.getAttribute('data-phone');
            const email = this.getAttribute('data-email');
            const address = this.getAttribute('data-address');
            const notes = this.getAttribute('data-notes');
            const status = this.getAttribute('data-status');

            const modalTitle = document.getElementById('customerModalTitle');
            if (modalTitle) modalTitle.textContent = 'Edit Customer Details';

            const actionInput = document.getElementById('customerFormAction');
            if (actionInput) actionInput.value = 'update-customer';

            const idInput = document.getElementById('customerIdInput');
            if (idInput) idInput.value = id;

            document.getElementById('custName').value = name || '';
            document.getElementById('custPhone').value = phone || '';
            document.getElementById('custEmail').value = email || '';
            document.getElementById('custAddress').value = address || '';
            document.getElementById('custNotes').value = notes || '';
            
            const activeSelect = document.getElementById('custActive');
            if (activeSelect) activeSelect.value = status || '1';

            window.openModal('customerModal');
        });
    });

    // 3. Deactivate / Delete Customer Confirmation Modal
    document.querySelectorAll('.btn-delete-customer').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');

            const deleteNameSpan = document.getElementById('deleteCustomerName');
            const deleteIdInput = document.getElementById('deleteCustomerId');

            if (deleteNameSpan) deleteNameSpan.textContent = name;
            if (deleteIdInput) deleteIdInput.value = id;

            window.openModal('deleteCustomerModal');
        });
    });
});
