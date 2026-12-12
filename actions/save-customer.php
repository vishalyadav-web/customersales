<?php
/**
 * Action: Create Customer
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\CustomerService;

AuthMiddleware::requireLogin();
verify_csrf();

$service = new CustomerService();
$result = $service->createCustomer($_POST);

if ($result['success']) {
    set_flash('success', $result['message']);
} else {
    set_flash('error', implode(' ', $result['errors']));
}

redirect('pages/customers.php');
