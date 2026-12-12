<?php
/**
 * REST API: Customers Endpoint
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\CustomerService;

header('Content-Type: application/json; charset=utf-8');

AuthMiddleware::requireLogin();

try {
    $service = new CustomerService();

    if (isset($_GET['query'])) {
        $query = trim($_GET['query']);
        $results = $service->searchCustomers($query, 10);
        echo json_encode([
            'success' => true,
            'data'    => $results
        ]);
        exit;
    }

    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $details = $service->getCustomerDetailsWithHistory($id);
        if (!$details) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Customer not found.'
            ]);
            exit;
        }
        echo json_encode([
            'success' => true,
            'data'    => $details
        ]);
        exit;
    }

    $list = $service->listCustomers($_GET);
    echo json_encode([
        'success' => true,
        'data'    => $list
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
