<?php

namespace App\Repositories;

use App\Database;
use PDO;

class PaymentRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function recordPayment(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO payments (transaction_id, amount, payment_date, payment_method, reference_no, notes, created_at)
             VALUES (:txn_id, :amount, :payment_date, :payment_method, :reference_no, :notes, NOW())"
        );
        $stmt->execute([
            ':txn_id'         => (int)$data['transaction_id'],
            ':amount'         => (float)$data['amount'],
            ':payment_date'   => $data['payment_date'],
            ':payment_method' => $data['payment_method'],
            ':reference_no'   => !empty($data['reference_no']) ? trim($data['reference_no']) : null,
            ':notes'          => !empty($data['notes']) ? trim($data['notes']) : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getByTransactionId(int $transactionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM payments WHERE transaction_id = :txn_id ORDER BY payment_date ASC, id ASC"
        );
        $stmt->execute([':txn_id' => $transactionId]);
        return $stmt->fetchAll();
    }

    public function getTotalPaidForTransaction(int $transactionId): float
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE transaction_id = :txn_id");
        $stmt->execute([':txn_id' => $transactionId]);
        return (float)$stmt->fetchColumn();
    }

    public function deletePayment(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM payments WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
