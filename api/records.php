<?php
/**
 * REST API: Transactions / Records Endpoint
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\TransactionService;

header('Content-Type: application/json; charset=utf-8');

AuthMiddleware::requireLogin();

try {
    $service = new TransactionService();

    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $txn = $service->getTransaction($id);
        if (!$txn) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Transaction record not found.'
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'data'    => $txn
        ]);
        exit;
    }

    $records = $service->listTransactions($_GET);
    echo json_encode([
        'success' => true,
        'data'    => $records
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
