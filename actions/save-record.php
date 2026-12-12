<?php
/**
 * Action: Create New Transaction
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\TransactionService;

AuthMiddleware::requireLogin();
verify_csrf();

$user = current_user();
$service = new TransactionService();

$result = $service->createTransaction($_POST, (int)$user['id']);

if ($result['success']) {
    unset($_SESSION['form_data']);
    unset($_SESSION['form_errors']);
    set_flash('success', $result['message']);
    redirect('pages/records.php');
} else {
    $_SESSION['form_data'] = $_POST;
    $_SESSION['form_errors'] = $result['errors'];
    set_flash('error', $result['errors']['general'] ?? 'Please resolve the highlighted validation errors.');
    redirect('pages/add-record.php');
}
