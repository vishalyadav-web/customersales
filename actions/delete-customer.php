<?php
/**
 * Action: Deactivate Customer (Soft-Delete)
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\CustomerService;

AuthMiddleware::requireLogin();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid customer ID.');
    redirect('pages/customers.php');
}

$service = new CustomerService();
$result = $service->deleteCustomer($id);

if ($result['success']) {
    set_flash('success', $result['message']);
} else {
    set_flash('error', $result['message']);
}

redirect('pages/customers.php');
