<?php

namespace App\Services;

use App\Repositories\CustomerRepository;
use App\Repositories\TransactionRepository;

class DashboardService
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

    /**
     * Resolve date range for a given period preset
     */
    public function resolveDateRange(string $period): array
    {
        $today = date('Y-m-d');

        switch ($period) {
            case 'today':
                return ['from' => $today, 'to' => $today, 'label' => 'Today'];

            case 'week':
                // Start of current week (Monday)
                $monday = date('Y-m-d', strtotime('monday this week'));
                return ['from' => $monday, 'to' => $today, 'label' => 'This Week'];

            case 'month':
                $firstOfMonth = date('Y-m-01');
                return ['from' => $firstOfMonth, 'to' => $today, 'label' => 'This Month'];

            case '6months':
                $sixMonthsAgo = date('Y-m-d', strtotime('-6 months'));
                return ['from' => $sixMonthsAgo, 'to' => $today, 'label' => 'Last 6 Months'];

            case 'year':
                $firstOfYear = date('Y-01-01');
                return ['from' => $firstOfYear, 'to' => $today, 'label' => 'This Year'];

            case 'all':
            default:
                return ['from' => null, 'to' => null, 'label' => 'All Time'];
        }
    }

    public function getDashboardData(string $period = 'month'): array
    {
        $range = $this->resolveDateRange($period);
        $fromDate = $range['from'];
        $toDate = $range['to'];

        // 1. KPI Today's stats (always current day for high-level pulse)
        $todayRange = $this->resolveDateRange('today');
        $todayTotals = $this->transactionRepo->getPeriodTotals($todayRange['from'], $todayRange['to']);

        // 2. Active Customers count
        $totalCustomers = $this->customerRepo->countActive();

        // 3. Filtered Period Totals
        $periodTotals = $this->transactionRepo->getPeriodTotals($fromDate, $toDate);

        // 4. Trend chart data
        $interval = in_array($period, ['6months', 'year', 'all']) ? 'month' : 'day';
        $trendRows = $this->transactionRepo->getSalesTrend($interval, $fromDate, $toDate);

        $chartLabels = [];
        $salesSeries = [];
        $profitSeries = [];

        foreach ($trendRows as $row) {
            $chartLabels[] = $row['period_label'];
            $salesSeries[] = (float)$row['total_sales'];
            $profitSeries[] = (float)$row['total_profit'];
        }

        // 5. Payment Status breakdown
        $statusRows = $this->transactionRepo->getStatusBreakdown($fromDate, $toDate);
        $statusSummary = [
            'Paid'    => ['count' => 0, 'amount' => 0.0],
            'Pending' => ['count' => 0, 'amount' => 0.0],
            'Partial' => ['count' => 0, 'amount' => 0.0],
        ];
        foreach ($statusRows as $s) {
            if (isset($statusSummary[$s['payment_status']])) {
                $statusSummary[$s['payment_status']] = [
                    'count'  => (int)$s['count'],
                    'amount' => (float)$s['total_amount'],
                ];
            }
        }

        // 6. Payment Method breakdown
        $methodRows = $this->transactionRepo->getMethodBreakdown($fromDate, $toDate);
        $methodLabels = [];
        $methodData = [];
        foreach ($methodRows as $m) {
            $methodLabels[] = $m['payment_method'];
            $methodData[] = (float)$m['total_amount'];
        }

        // 7. Recent Transactions (last 6)
        $recentTransactions = $this->transactionRepo->getRecent(6);

        // 8. Top 5 Customers
        $topCustomers = $this->transactionRepo->getTopCustomers(5, $fromDate, $toDate);

        return [
            'period'             => $period,
            'period_label'       => $range['label'],
            'from_date'          => $fromDate,
            'to_date'            => $toDate,
            'today_kpis'         => [
                'sales'        => $todayTotals['total_sales'],
                'profit'       => $todayTotals['total_profit'],
                'transactions' => $todayTotals['total_transactions'],
                'customers'    => $totalCustomers,
            ],
            'period_kpis'        => [
                'sales'                 => $periodTotals['total_sales'],
                'profit'                => $periodTotals['total_profit'],
                'transactions'          => $periodTotals['total_transactions'],
                'unique_customers'      => $periodTotals['unique_customers'],
                'total_paid'            => $periodTotals['total_paid'],
                'avg_transaction_value' => $periodTotals['avg_transaction_value'],
            ],
            'chart_trend'        => [
                'labels' => $chartLabels,
                'sales'  => $salesSeries,
                'profit' => $profitSeries,
            ],
            'status_breakdown'   => $statusSummary,
            'method_breakdown'   => [
                'labels' => $methodLabels,
                'data'   => $methodData,
            ],
            'recent_transactions'=> $recentTransactions,
            'top_customers'      => $topCustomers,
        ];
    }
}
