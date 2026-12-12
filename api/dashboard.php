<?php
/**
 * REST API: Dashboard Statistics Endpoint
 * Returns JSON payload for metrics and charts
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\DashboardService;

header('Content-Type: application/json; charset=utf-8');

// Require authentication
AuthMiddleware::requireLogin();

try {
    $period = trim($_GET['period'] ?? 'month');
    $service = new DashboardService();
    $data = $service->getDashboardData($period);

    echo json_encode([
        'success' => true,
        'data'    => $data
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load dashboard data: ' . $e->getMessage()
    ]);
}
