<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;

/**
 * Database Service
 * 
 * Handles database connections and operations using PDO.
 */
class DatabaseService
{
    private ?PDO $connection = null;
    private string $host;
    private string $database;
    private string $username;
    private string $password;
    private string $charset;

    public function __construct()
    {
        $this->host = $_ENV['DB_HOST'] ?? 'localhost';
        $this->database = $_ENV['DB_DATABASE'] ?? 'jobkash';
        $this->username = $_ENV['DB_USERNAME'] ?? 'root';
        $this->password = $_ENV['DB_PASSWORD'] ?? '';
        $this->charset = 'utf8mb4';
    }

    /**
     * Get database connection
     */
    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $this->connect();
        }

        return $this->connection;
    }

    /**
     * Connect to database
     */
    private function connect(): void
    {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->database};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
            ];

            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            throw new \Exception("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Execute a query and return results
     */
    public function query(string $sql, array $params = []): array
    {
        try {
            return $this->runWithReconnect(function() use ($sql, $params) {
                $stmt = $this->getConnection()->prepare($sql);
                $stmt->execute($params);
                return $stmt->fetchAll();
            }, 'Query failed');
        } catch (PDOException $e) {
            throw new \Exception("Query failed: " . $e->getMessage());
        }
    }

    /**
     * Execute a query and return single result
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        try {
            return $this->runWithReconnect(function() use ($sql, $params) {
                $stmt = $this->getConnection()->prepare($sql);
                $stmt->execute($params);
                $result = $stmt->fetch();
                return $result ?: null;
            }, 'Query failed');
        } catch (PDOException $e) {
            throw new \Exception("Query failed: " . $e->getMessage());
        }
    }

    /**
     * Execute a query without returning results
     */
    public function execute(string $sql, array $params = []): bool
    {
        try {
            return $this->runWithReconnect(function() use ($sql, $params) {
                $stmt = $this->getConnection()->prepare($sql);
                return $stmt->execute($params);
            }, 'Execute failed');
        } catch (PDOException $e) {
            throw new \Exception("Execute failed: " . $e->getMessage());
        }
    }

    /**
     * Retry once on dropped connection errors
     */
    private function runWithReconnect(callable $fn, string $errorPrefix)
    {
        try {
            return $fn();
        } catch (PDOException $e) {
            $message = $e->getMessage();
            if ($this->isReconnectableError($message)) {
                $this->connection = null;
                try {
                    $this->connect();
                    return $fn();
                } catch (PDOException $retryException) {
                    throw new \Exception($errorPrefix . ': ' . $retryException->getMessage());
                }
            }

            throw new \Exception($errorPrefix . ': ' . $message);
        }
    }

    /**
     * Check if error is a dropped connection
     */
    private function isReconnectableError(string $message): bool
    {
        $message = strtolower($message);
        return strpos($message, 'server has gone away') !== false
            || strpos($message, 'packets out of order') !== false
            || strpos($message, 'lost connection') !== false;
    }

    /**
     * Get last insert ID
     */
    public function lastInsertId(): int
    {
        return (int) $this->getConnection()->lastInsertId();
    }

    /**
     * Check if connection is active
     */
    public function isConnected(): bool
    {
        try {
            $this->getConnection()->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}