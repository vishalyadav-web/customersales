<?php

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Database Connection Manager (Singleton)
 * Provides a shared, robust PDO connection across repositories.
 */
class Database
{
    private static ?PDO $instance = null;

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {}

    /**
     * Get the active PDO connection instance
     *
     * @return PDO
     * @throws RuntimeException
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $configPath = dirname(__DIR__) . '/config/database.php';
            if (!file_exists($configPath)) {
                throw new RuntimeException("Database configuration file not found at: {$configPath}");
            }

            $config = require $configPath;

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['database'],
                $config['charset'] ?? 'utf8mb4'
            );

            try {
                self::$instance = new PDO(
                    $dsn,
                    $config['username'],
                    $config['password'],
                    $config['options'] ?? []
                );
            } catch (PDOException $e) {
                // Log the real error privately
                error_log("Database Connection Error: " . $e->getMessage());
                // Throw sanitized error to prevent credential exposure
                throw new RuntimeException("Could not connect to the database. Please verify your connection settings and ensure MySQL is running.");
            }
        }

        return self::$instance;
    }

    /**
     * Begin a database transaction
     */
    public static function beginTransaction(): bool
    {
        return self::getConnection()->beginTransaction();
    }

    /**
     * Commit the current transaction
     */
    public static function commit(): bool
    {
        return self::getConnection()->commit();
    }

    /**
     * Rollback the current transaction
     */
    public static function rollBack(): bool
    {
        if (self::getConnection()->inTransaction()) {
            return self::getConnection()->rollBack();
        }
        return false;
    }

    /**
     * Check if currently within an active transaction
     */
    public static function inTransaction(): bool
    {
        return self::getConnection()->inTransaction();
    }

    /**
     * Reset connection instance (useful during testing)
     */
    public static function reset(): void
    {
        self::$instance = null;
    }
}
