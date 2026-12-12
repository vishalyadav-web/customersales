<?php

namespace App\Repositories;

use App\Database;
use PDO;

class CustomerRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, 
                    COUNT(t.id) AS total_transactions,
                    COALESCE(SUM(t.sales_amount), 0) AS total_sales,
                    COALESCE(SUM(t.profit_amount), 0) AS total_profit,
                    COALESCE(SUM(t.paid_amount), 0) AS total_paid,
                    MAX(t.transaction_date) AS last_transaction_date
             FROM customers c
             LEFT JOIN transactions t ON c.id = t.customer_id AND t.is_archived = 0
             WHERE c.id = :id
             GROUP BY c.id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByPhone(string $phone, ?int $excludeId = null): ?array
    {
        $sql = "SELECT id, name, phone, email FROM customers WHERE phone = :phone";
        $params = [':phone' => trim($phone)];
        if ($excludeId) {
            $sql .= " AND id != :excludeId";
            $params[':excludeId'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email, ?int $excludeId = null): ?array
    {
        if (empty(trim($email))) {
            return null;
        }
        $sql = "SELECT id, name, phone, email FROM customers WHERE email = :email";
        $params = [':email' => strtolower(trim($email))];
        if ($excludeId) {
            $sql .= " AND id != :excludeId";
            $params[':excludeId'] = $excludeId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listAll(array $params = []): array
    {
        $search = trim($params['search'] ?? '');
        $status = $params['status'] ?? 'all';
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = max(5, min(100, (int)($params['per_page'] ?? 15)));
        $offset = ($page - 1) * $perPage;

        // Sorting whitelist
        $sortColumnMap = [
            'name'         => 'c.name',
            'phone'        => 'c.phone',
            'email'        => 'c.email',
            'created_at'   => 'c.created_at',
            'total_sales'  => 'total_sales',
            'transactions' => 'total_transactions',
            'last_txn'     => 'last_transaction_date',
        ];
        $sort = $params['sort'] ?? 'created_at';
        $direction = strtolower($params['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $orderBy = $sortColumnMap[$sort] ?? 'c.created_at';

        $whereClauses = [];
        $bindings = [];

        if ($search !== '') {
            $whereClauses[] = "(c.name LIKE :s_name OR c.phone LIKE :s_phone OR c.email LIKE :s_email)";
            $bindings[':s_name'] = "%{$search}%";
            $bindings[':s_phone'] = "%{$search}%";
            $bindings[':s_email'] = "%{$search}%";
        }

        if ($status === 'active') {
            $whereClauses[] = "c.is_active = 1";
        } elseif ($status === 'inactive') {
            $whereClauses[] = "c.is_active = 0";
        }

        $whereSql = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

        // Count query
        $countSql = "SELECT COUNT(*) FROM customers c {$whereSql}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($bindings);
        $totalRecords = (int)$countStmt->fetchColumn();

        // Data query with aggregated sales metrics
        $dataSql = "
            SELECT 
                c.id, c.name, c.phone, c.email, c.address, c.notes, c.is_active, c.created_at,
                COUNT(t.id) AS total_transactions,
                COALESCE(SUM(t.sales_amount), 0) AS total_sales,
                COALESCE(SUM(t.profit_amount), 0) AS total_profit,
                COALESCE(SUM(t.paid_amount), 0) AS total_paid,
                MAX(t.transaction_date) AS last_transaction_date
            FROM customers c
            LEFT JOIN transactions t ON c.id = t.customer_id AND t.is_archived = 0
            {$whereSql}
            GROUP BY c.id
            ORDER BY {$orderBy} {$direction}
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
        ];
    }

    public function search(string $query, int $limit = 10): array
    {
        $term = trim($query);
        if ($term === '') {
            $stmt = $this->db->prepare("SELECT id, name, phone, email FROM customers WHERE is_active = 1 ORDER BY name ASC LIMIT :lim");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare(
            "SELECT id, name, phone, email 
             FROM customers 
             WHERE is_active = 1 
               AND (name LIKE :term1 OR phone LIKE :term2 OR email LIKE :term3)
             ORDER BY name ASC 
             LIMIT :lim"
        );
        $stmt->bindValue(':term1', "%{$term}%");
        $stmt->bindValue(':term2', "%{$term}%");
        $stmt->bindValue(':term3', "%{$term}%");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO customers (name, phone, email, address, notes, is_active, created_at)
             VALUES (:name, :phone, :email, :address, :notes, :is_active, NOW())"
        );
        $stmt->execute([
            ':name'      => trim($data['name']),
            ':phone'     => trim($data['phone']),
            ':email'     => !empty($data['email']) ? strtolower(trim($data['email'])) : null,
            ':address'   => !empty($data['address']) ? trim($data['address']) : null,
            ':notes'     => !empty($data['notes']) ? trim($data['notes']) : null,
            ':is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE customers SET 
                name = :name,
                phone = :phone,
                email = :email,
                address = :address,
                notes = :notes,
                is_active = :is_active,
                updated_at = NOW()
             WHERE id = :id"
        );
        return $stmt->execute([
            ':id'        => $id,
            ':name'      => trim($data['name']),
            ':phone'     => trim($data['phone']),
            ':email'     => !empty($data['email']) ? strtolower(trim($data['email'])) : null,
            ':address'   => !empty($data['address']) ? trim($data['address']) : null,
            ':notes'     => !empty($data['notes']) ? trim($data['notes']) : null,
            ':is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ]);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE customers SET is_active = 0, updated_at = NOW() WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function countActive(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM customers WHERE is_active = 1");
        return (int)$stmt->fetchColumn();
    }
}
