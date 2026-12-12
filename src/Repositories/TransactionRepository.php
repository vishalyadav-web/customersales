<?php

namespace App\Repositories;

use App\Database;
use PDO;

class TransactionRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, 
                    c.name AS customer_name,
                    c.phone AS customer_phone,
                    c.email AS customer_email,
                    u.name AS created_by_name
             FROM transactions t
             JOIN customers c ON t.customer_id = c.id
             LEFT JOIN users u ON t.created_by = u.id
             WHERE t.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function generateInvoiceNo(): string
    {
        $year = date('Y');
        $rawPrefix = function_exists('get_setting') ? (string)get_setting('invoice_prefix', 'INV-') : 'INV-';
        $basePrefix = trim($rawPrefix) !== '' ? trim($rawPrefix) : 'INV-';
        if (!str_ends_with($basePrefix, '-')) {
            $basePrefix .= '-';
        }
        $prefix = "{$basePrefix}{$year}-";

        $stmt = $this->db->prepare(
            "SELECT invoice_no FROM transactions WHERE invoice_no LIKE :prefix"
        );
        $stmt->execute([':prefix' => "{$prefix}%"]);

        $maxNum = 0;
        $prefixLen = strlen($prefix);
        while (($inv = $stmt->fetchColumn()) !== false) {
            $suffix = substr((string)$inv, $prefixLen);
            if (ctype_digit($suffix)) {
                $num = (int)$suffix;
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $next = $maxNum + 1;
        $checkStmt = $this->db->prepare("SELECT 1 FROM transactions WHERE invoice_no = :inv LIMIT 1");
        do {
            $candidate = $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
            $checkStmt->execute([':inv' => $candidate]);
            $exists = (bool)$checkStmt->fetchColumn();
            if ($exists) {
                $next++;
            }
        } while ($exists);

        return $candidate;
    }

    public function listAll(array $params = []): array
    {
        $search = trim($params['search'] ?? '');
        $status = $params['status'] ?? 'all';
        $method = $params['method'] ?? 'all';
        $customerId = !empty($params['customer_id']) ? (int)$params['customer_id'] : null;
        $fromDate = !empty($params['from_date']) ? $params['from_date'] : null;
        $toDate = !empty($params['to_date']) ? $params['to_date'] : null;
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = max(5, min(100, (int)($params['per_page'] ?? 15)));
        $offset = ($page - 1) * $perPage;

        // Sorting whitelist
        $sortColumnMap = [
            'date'     => 't.transaction_date',
            'invoice'  => 't.invoice_no',
            'customer' => 'c.name',
            'amount'   => 't.sales_amount',
            'profit'   => 't.profit_amount',
            'status'   => 't.payment_status',
            'created'  => 't.created_at',
        ];
        $sort = $params['sort'] ?? 'date';
        $direction = strtolower($params['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $orderBy = $sortColumnMap[$sort] ?? 't.transaction_date';

        $whereClauses = ['t.is_archived = 0'];
        $bindings = [];

        if ($search !== '') {
            $whereClauses[] = "(t.invoice_no LIKE :s_inv OR t.product_service LIKE :s_prod OR c.name LIKE :s_name OR c.phone LIKE :s_phone)";
            $bindings[':s_inv'] = "%{$search}%";
            $bindings[':s_prod'] = "%{$search}%";
            $bindings[':s_name'] = "%{$search}%";
            $bindings[':s_phone'] = "%{$search}%";
        }

        if ($customerId !== null) {
            $whereClauses[] = "t.customer_id = :cust_id";
            $bindings[':cust_id'] = $customerId;
        }

        if ($status !== 'all' && in_array($status, ['Paid', 'Pending', 'Partial'])) {
            $whereClauses[] = "t.payment_status = :status";
            $bindings[':status'] = $status;
        }

        if ($method !== 'all' && !empty($method)) {
            $whereClauses[] = "t.payment_method = :method";
            $bindings[':method'] = $method;
        }

        if ($fromDate !== null) {
            $whereClauses[] = "t.transaction_date >= :from_date";
            $bindings[':from_date'] = $fromDate;
        }

        if ($toDate !== null) {
            $whereClauses[] = "t.transaction_date <= :to_date";
            $bindings[':to_date'] = $toDate;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

        // Aggregates & Total Count
        $aggSql = "
            SELECT 
                COUNT(*) AS total_records,
                COALESCE(SUM(t.sales_amount), 0) AS total_sales,
                COALESCE(SUM(t.profit_amount), 0) AS total_profit,
                COALESCE(SUM(t.paid_amount), 0) AS total_paid
            FROM transactions t
            JOIN customers c ON t.customer_id = c.id
            {$whereSql}
        ";
        $aggStmt = $this->db->prepare($aggSql);
        $aggStmt->execute($bindings);
        $aggregates = $aggStmt->fetch() ?: ['total_records' => 0, 'total_sales' => 0, 'total_profit' => 0, 'total_paid' => 0];

        $totalRecords = (int)$aggregates['total_records'];

        // Data query
        $dataSql = "
            SELECT 
                t.*,
                c.name AS customer_name,
                c.phone AS customer_phone,
                c.email AS customer_email,
                u.name AS created_by_name
            FROM transactions t
            JOIN customers c ON t.customer_id = c.id
            LEFT JOIN users u ON t.created_by = u.id
            {$whereSql}
            ORDER BY {$orderBy} {$direction}, t.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($dataSql);
        foreach ($bindings as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'data'         => $rows,
            'total'        => $totalRecords,
            'page'         => $page,
            'per_page'     => $perPage,
            'total_pages'  => ceil($totalRecords / $perPage),
            'aggregates'   => [
                'total_sales'  => (float)$aggregates['total_sales'],
                'total_profit' => (float)$aggregates['total_profit'],
                'total_paid'   => (float)$aggregates['total_paid'],
            ]
        ];
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO transactions (
                invoice_no, customer_id, created_by, transaction_date,
                product_service, quantity, unit_price, sales_amount,
                cost_amount, profit_amount, paid_amount, payment_status,
                payment_method, notes, is_archived, created_at
            ) VALUES (
                :invoice_no, :customer_id, :created_by, :transaction_date,
                :product_service, :quantity, :unit_price, :sales_amount,
                :cost_amount, :profit_amount, :paid_amount, :payment_status,
                :payment_method, :notes, 0, NOW()
            )"
        );

        $stmt->execute([
            ':invoice_no'       => $data['invoice_no'],
            ':customer_id'      => (int)$data['customer_id'],
            ':created_by'       => !empty($data['created_by']) ? (int)$data['created_by'] : null,
            ':transaction_date' => $data['transaction_date'],
            ':product_service'  => trim($data['product_service']),
            ':quantity'         => (float)($data['quantity'] ?? 1.00),
            ':unit_price'       => (float)($data['unit_price'] ?? 0.00),
            ':sales_amount'     => (float)$data['sales_amount'],
            ':cost_amount'      => (float)($data['cost_amount'] ?? 0.00),
            ':profit_amount'    => (float)$data['profit_amount'],
            ':paid_amount'      => (float)($data['paid_amount'] ?? 0.00),
            ':payment_status'   => $data['payment_status'],
            ':payment_method'   => $data['payment_method'],
            ':notes'            => !empty($data['notes']) ? trim($data['notes']) : null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE transactions SET
                customer_id = :customer_id,
                transaction_date = :transaction_date,
                product_service = :product_service,
                quantity = :quantity,
                unit_price = :unit_price,
                sales_amount = :sales_amount,
                cost_amount = :cost_amount,
                profit_amount = :profit_amount,
                paid_amount = :paid_amount,
                payment_status = :payment_status,
                payment_method = :payment_method,
                notes = :notes,
                updated_at = NOW()
             WHERE id = :id"
        );

        return $stmt->execute([
            ':id'               => $id,
            ':customer_id'      => (int)$data['customer_id'],
            ':transaction_date' => $data['transaction_date'],
            ':product_service'  => trim($data['product_service']),
            ':quantity'         => (float)($data['quantity'] ?? 1.00),
            ':unit_price'       => (float)($data['unit_price'] ?? 0.00),
            ':sales_amount'     => (float)$data['sales_amount'],
            ':cost_amount'      => (float)($data['cost_amount'] ?? 0.00),
            ':profit_amount'    => (float)$data['profit_amount'],
            ':paid_amount'      => (float)($data['paid_amount'] ?? 0.00),
            ':payment_status'   => $data['payment_status'],
            ':payment_method'   => $data['payment_method'],
            ':notes'            => !empty($data['notes']) ? trim($data['notes']) : null,
        ]);
    }

    public function archive(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE transactions SET is_archived = 1, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function getRecent(int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, c.name AS customer_name, c.phone AS customer_phone
             FROM transactions t
             JOIN customers c ON t.customer_id = c.id
             WHERE t.is_archived = 0
             ORDER BY t.transaction_date DESC, t.id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTopCustomers(int $limit = 5, ?string $fromDate = null, ?string $toDate = null): array
    {
        $where = ['t.is_archived = 0', 'c.is_active = 1'];
        $bindings = [];

        if ($fromDate) {
            $where[] = 't.transaction_date >= :from_date';
            $bindings[':from_date'] = $fromDate;
        }
        if ($toDate) {
            $where[] = 't.transaction_date <= :to_date';
            $bindings[':to_date'] = $toDate;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT 
                c.id, c.name, c.phone, c.email,
                COUNT(t.id) AS transaction_count,
                SUM(t.sales_amount) AS total_sales,
                SUM(t.profit_amount) AS total_profit
            FROM customers c
            JOIN transactions t ON c.id = t.customer_id
            WHERE {$whereSql}
            GROUP BY c.id
            ORDER BY total_sales DESC
            LIMIT :lim
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($bindings as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPeriodTotals(?string $fromDate = null, ?string $toDate = null): array
    {
        $where = ['is_archived = 0'];
        $bindings = [];

        if ($fromDate) {
            $where[] = 'transaction_date >= :from_date';
            $bindings[':from_date'] = $fromDate;
        }
        if ($toDate) {
            $where[] = 'transaction_date <= :to_date';
            $bindings[':to_date'] = $toDate;
        }

        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT 
                COUNT(*) AS total_transactions,
                COUNT(DISTINCT customer_id) AS unique_customers,
                COALESCE(SUM(sales_amount), 0) AS total_sales,
                COALESCE(SUM(profit_amount), 0) AS total_profit,
                COALESCE(SUM(paid_amount), 0) AS total_paid,
                COALESCE(AVG(sales_amount), 0) AS avg_transaction_value
             FROM transactions
             WHERE {$whereSql}"
        );
        $stmt->execute($bindings);
        $res = $stmt->fetch();

        return [
            'total_transactions'     => (int)($res['total_transactions'] ?? 0),
            'unique_customers'      => (int)($res['unique_customers'] ?? 0),
            'total_sales'           => (float)($res['total_sales'] ?? 0),
            'total_profit'          => (float)($res['total_profit'] ?? 0),
            'total_paid'            => (float)($res['total_paid'] ?? 0),
            'avg_transaction_value' => (float)($res['avg_transaction_value'] ?? 0),
        ];
    }

    public function getSalesTrend(string $interval = 'day', ?string $fromDate = null, ?string $toDate = null): array
    {
        $where = ['is_archived = 0'];
        $bindings = [];

        if ($fromDate) {
            $where[] = 'transaction_date >= :from_date';
            $bindings[':from_date'] = $fromDate;
        }
        if ($toDate) {
            $where[] = 'transaction_date <= :to_date';
            $bindings[':to_date'] = $toDate;
        }

        $whereSql = implode(' AND ', $where);

        if ($interval === 'month') {
            $dateFormat = '%Y-%m';
            $labelFormat = '%b %Y';
        } else {
            $dateFormat = '%Y-%m-%d';
            $labelFormat = '%d %b';
        }

        $sql = "
            SELECT 
                DATE_FORMAT(transaction_date, '{$dateFormat}') AS period_key,
                DATE_FORMAT(transaction_date, '{$labelFormat}') AS period_label,
                COUNT(*) AS transaction_count,
                SUM(sales_amount) AS total_sales,
                SUM(profit_amount) AS total_profit
            FROM transactions
            WHERE {$whereSql}
            GROUP BY period_key, period_label
            ORDER BY period_key ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }

    public function getStatusBreakdown(?string $fromDate = null, ?string $toDate = null): array
    {
        $where = ['is_archived = 0'];
        $bindings = [];

        if ($fromDate) {
            $where[] = 'transaction_date >= :from_date';
            $bindings[':from_date'] = $fromDate;
        }
        if ($toDate) {
            $where[] = 'transaction_date <= :to_date';
            $bindings[':to_date'] = $toDate;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT 
                payment_status,
                COUNT(*) AS count,
                COALESCE(SUM(sales_amount), 0) AS total_amount,
                COALESCE(SUM(paid_amount), 0) AS total_paid
            FROM transactions
            WHERE {$whereSql}
            GROUP BY payment_status
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }

    public function getMethodBreakdown(?string $fromDate = null, ?string $toDate = null): array
    {
        $where = ['is_archived = 0'];
        $bindings = [];

        if ($fromDate) {
            $where[] = 'transaction_date >= :from_date';
            $bindings[':from_date'] = $fromDate;
        }
        if ($toDate) {
            $where[] = 'transaction_date <= :to_date';
            $bindings[':to_date'] = $toDate;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "
            SELECT 
                payment_method,
                COUNT(*) AS count,
                COALESCE(SUM(sales_amount), 0) AS total_amount
            FROM transactions
            WHERE {$whereSql}
            GROUP BY payment_method
            ORDER BY total_amount DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }
}
