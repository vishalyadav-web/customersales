<?php

namespace App\Repositories;

use App\Database;
use PDO;

class UserRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, password_hash, role, is_active, last_login_at, created_at, updated_at 
             FROM users 
             WHERE email = :email LIMIT 1"
        );
        $stmt->execute([':email' => strtolower(trim($email))]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, role, is_active, last_login_at, created_at, updated_at 
             FROM users 
             WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, password_hash, role, is_active, created_at)
             VALUES (:name, :email, :password_hash, :role, :is_active, NOW())"
        );
        $stmt->execute([
            ':name'          => trim($data['name']),
            ':email'         => strtolower(trim($data['email'])),
            ':password_hash' => $data['password_hash'],
            ':role'          => $data['role'] ?? 'admin',
            ':is_active'     => $data['is_active'] ?? 1,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updatePassword(int $userId, string $newPasswordHash): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id"
        );
        return $stmt->execute([
            ':hash' => $newPasswordHash,
            ':id'   => $userId
        ]);
    }

    public function updateProfile(int $userId, string $name, string $email): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET name = :name, email = :email, updated_at = NOW() WHERE id = :id"
        );
        return $stmt->execute([
            ':name'  => trim($name),
            ':email' => strtolower(trim($email)),
            ':id'    => $userId
        ]);
    }

    public function updateLastLogin(int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
        return $stmt->execute([':id' => $userId]);
    }

    public function recordLoginAttempt(string $ip, string $email, bool $success): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO login_attempts (ip_address, email, attempted_at, is_success) 
             VALUES (:ip, :email, NOW(), :is_success)"
        );
        $stmt->execute([
            ':ip'         => $ip,
            ':email'      => strtolower(trim($email)),
            ':is_success' => $success ? 1 : 0
        ]);
    }

    public function isRateLimited(string $ip, string $email, int $maxAttempts = 5, int $lockoutMinutes = 15): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM login_attempts 
             WHERE (ip_address = :ip OR email = :email) 
               AND is_success = 0 
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)"
        );
        $stmt->execute([
            ':ip'      => $ip,
            ':email'   => strtolower(trim($email)),
            ':minutes' => $lockoutMinutes
        ]);
        $attempts = (int)$stmt->fetchColumn();
        return $attempts >= $maxAttempts;
    }

    public function countUsers(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
        return (int)$stmt->fetchColumn();
    }
}
