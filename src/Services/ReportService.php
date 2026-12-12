<?php

namespace App\Services;

use App\Repositories\CustomerRepository;
use App\Repositories\TransactionRepository;

class ReportService
{
    private TransactionRepository $transactionRepo;
    private CustomerRepository $customerRepo;

    public function __construct(
        ?TransactionRepository $transactionRepo = null,
        ?CustomerRepository $customerRepo = null
    ) {
        $this->transactionRepo = $transactionRepo ?? new TransactionRepository();
        $this->customerRepo = $customerRepo ?? new CustomerRepository();
    }

    public function resolveDateFilter(string $period, ?string $customFrom = null, ?string $customTo = null): array
    {
        $today = date('Y-m-d');

        switch ($period) {
            case 'daily':
                return ['from' => $today, 'to' => $today, 'label' => 'Today (' . date('d M Y') . ')'];

            case 'weekly':
                $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
                return ['from' => $sevenDaysAgo, 'to' => $today, 'label' => 'Last 7 Days'];

            case 'monthly':
                $firstOfMonth = date('Y-m-01');
                return ['from' => $firstOfMonth, 'to' => $today, 'label' => 'This Month (' . date('F Y') . ')'];

            case '6months':
                $sixMonthsAgo = date('Y-m-d', strtotime('-6 months'));
                return ['from' => $sixMonthsAgo, 'to' => $today, 'label' => 'Last 6 Months'];

            case 'yearly':
                $firstOfYear = date('Y-01-01');
                return ['from' => $firstOfYear, 'to' => $today, 'label' => 'This Year (' . date('Y') . ')'];

            case 'custom':
                $from = $customFrom && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customFrom) ? $customFrom : date('Y-m-01');
                $to = $customTo && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customTo) ? $customTo : $today;
                if ($from > $to) {
                    $tmp = $from;
                    $from = $to;
                    $to = $tmp;
                }
                return ['from' => $from, 'to' => $to, 'label' => "Custom ({$from} to {$to})"];

            default:
                return ['from' => date('Y-m-01'), 'to' => $today, 'label' => 'This Month'];
        }
    }

    public function generateReport(string $period = 'monthly', ?string $customFrom = null, ?string $customTo = null, int $page = 1, int $perPage = 15): array
    {
        $range = $this->resolveDateFilter($period, $customFrom, $customTo);
        $fromDate = $range['from'];
        $toDate = $range['to'];

        // 1. Core summary aggregates
        $totals = $this->transactionRepo->getPeriodTotals($fromDate, $toDate);
        $outstanding = max(0.00, $totals['total_sales'] - $totals['total_paid']);

        // 2. Trend analysis
        $interval = in_array($period, ['6months', 'yearly']) ? 'month' : 'day';
        $trendData = $this->transactionRepo->getSalesTrend($interval, $fromDate, $toDate);

        // 3. Status breakdown
        $statusBreakdown = $this->transactionRepo->getStatusBreakdown($fromDate, $toDate);

        // 4. Method breakdown
        $methodBreakdown = $this->transactionRepo->getMethodBreakdown($fromDate, $toDate);

        // 5. Customer performance summary in this period
        $topCustomers = $this->transactionRepo->getTopCustomers(8, $fromDate, $toDate);

        // 6. Paginated transactions
        $transactions = $this->transactionRepo->listAll([
            'from_date' => $fromDate,
            'to_date'   => $toDate,
            'page'      => $page,
            'per_page'  => $perPage,
        ]);

        return [
            'period'           => $period,
            'period_label'     => $range['label'],
            'from_date'        => $fromDate,
            'to_date'          => $toDate,
            'summary'          => array_merge($totals, ['total_outstanding' => $outstanding]),
            'trend'            => $trendData,
            'status_breakdown' => $statusBreakdown,
            'method_breakdown' => $methodBreakdown,
            'top_customers'    => $topCustomers,
            'transactions'     => $transactions,
        ];
    }

    /**
     * Stream CSV export directly to client
     */
    public function exportCsv(string $period = 'monthly', ?string $customFrom = null, ?string $customTo = null): void
    {
        $range = $this->resolveDateFilter($period, $customFrom, $customTo);
        $fromDate = $range['from'];
        $toDate = $range['to'];

        // Fetch all matching records (without pagination limit)
        $result = $this->transactionRepo->listAll([
            'from_date' => $fromDate,
            'to_date'   => $toDate,
            'per_page'  => 10000,
            'page'      => 1,
        ]);

        $filename = "sales_report_" . date('Ymd_His') . ".csv";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        // Add UTF-8 BOM for Excel compatibility
        fputs($output, "\xEF\xBB\xBF");

        // Header row
        fputcsv($output, [
            'Invoice No',
            'Date',
            'Customer Name',
            'Customer Phone',
            'Product / Service',
            'Quantity',
            'Sales Amount',
            'Cost Amount',
            'Profit Amount',
            'Paid Amount',
            'Balance Due',
            'Payment Status',
            'Payment Method',
            'Notes'
        ]);

        foreach ($result['data'] as $row) {
            $sales = (float)$row['sales_amount'];
            $paid = (float)$row['paid_amount'];
            $balance = max(0.0, $sales - $paid);

            // Protection against CSV Formula Injection
            $sanitize = function ($val) {
                $str = (string)$val;
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'])) {
                    return "'" . $str;
                }
                return $str;
            };

            fputcsv($output, [
                $sanitize($row['invoice_no']),
                $row['transaction_date'],
                $sanitize($row['customer_name']),
                $sanitize($row['customer_phone']),
                $sanitize($row['product_service']),
                $row['quantity'],
                number_format($sales, 2, '.', ''),
                number_format((float)$row['cost_amount'], 2, '.', ''),
                number_format((float)$row['profit_amount'], 2, '.', ''),
                number_format($paid, 2, '.', ''),
                number_format($balance, 2, '.', ''),
                $row['payment_status'],
                $row['payment_method'],
                $sanitize($row['notes'] ?? ''),
            ]);
        }

        fclose($output);
        exit;
    }
}
