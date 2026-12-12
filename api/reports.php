<?php
/**
 * REST API: Reports & Analytics Endpoint
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\ReportService;

header('Content-Type: application/json; charset=utf-8');

AuthMiddleware::requireLogin();

try {
    $service = new ReportService();

    $period = trim($_GET['period'] ?? 'monthly');
    $from = $_GET['from_date'] ?? null;
    $to = $_GET['to_date'] ?? null;

    $report = $service->generateReport($period, $from, $to);

    echo json_encode([
        'success' => true,
        'data'    => $report
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate report: ' . $e->getMessage()
    ]);
}
