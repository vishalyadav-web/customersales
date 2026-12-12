<?php
/**
 * Action: Update Existing Transaction
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\TransactionService;

AuthMiddleware::requireLogin();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid transaction ID.');
    redirect('pages/records.php');
}

$service = new TransactionService();
$result = $service->updateTransaction($id, $_POST);

if ($result['success']) {
    unset($_SESSION['form_errors']);
    set_flash('success', $result['message']);
    redirect('pages/records.php');
} else {
    $_SESSION['form_errors'] = $result['errors'];
    set_flash('error', $result['errors']['general'] ?? 'Please resolve the highlighted validation errors.');
    redirect("pages/edit-record.php?id={$id}");
}
