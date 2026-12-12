<?php
/**
 * Action: Archive / Soft-delete Transaction Record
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
$result = $service->archiveTransaction($id);

if ($result['success']) {
    set_flash('success', $result['message']);
} else {
    set_flash('error', $result['message']);
}

redirect('pages/records.php');
