<?php
/**
 * Action: Export Filtered Transactions to CSV
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Services\ReportService;

AuthMiddleware::requireLogin();

$period = trim($_GET['period'] ?? 'monthly');
$fromDate = $_GET['from_date'] ?? null;
$toDate = $_GET['to_date'] ?? null;

$service = new ReportService();
$service->exportCsv($period, $fromDate, $toDate);
