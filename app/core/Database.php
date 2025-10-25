<?php

namespace App\Core;

use PDO;
use PDOException;
use Exception;

/**
 * Database connection manager
 * Handles PDO connections with connection pooling and query execution
 */
class Database
{
    private $connection;
    private $config;
    private static $instances = [];
    private static $connectionPool = [];
    private static $maxConnections = 10;
    private static $activeConnections = 0;

    public function __construct(array $config = null)
    {
        $this->config = $config ?? $this->getDefaultConfig();
        $this->connect();
    }

    /**
     * Get database instance (singleton per configuration)
     */
    public static function getInstance(array $config = null): self
    {
        $key = md5(serialize($config ?? []));
        
        if (!isset(self::$instances[$key])) {
            self::$instances[$key] = new self($config);
        }
        
        return self::$instances[$key];
    }

    /**
     * Get connection from pool or create new one
     */
    public static function getPooledConnection(array $config = null): self
    {
        $key = md5(serialize($config ?? []));
        
        // Try to get from pool first
        if (!empty(self::$connectionPool[$key])) {
            return array_pop(self::$connectionPool[$key]);
        }
        
        // Create new connection if under limit
        if (self::$activeConnections < self::$maxConnections) {
            self::$activeConnections++;
            return new self($config);
        }
        
        // Fallback to singleton
        return self::getInstance($config);
    }

    /**
     * Return connection to pool
     */
    public function returnToPool(): void
    {
        $key = md5(serialize($this->config));
        
        if (!isset(self::$connectionPool[$key])) {
            self::$connectionPool[$key] = [];
        }
        
        if (count(self::$connectionPool[$key]) < 5) { // Max 5 connections per pool
            self::$connectionPool[$key][] = $this;
        } else {
            self::$activeConnections--;
        }
    }

    /**
     * Establish database connection
     */
    private function connect(): void
    {
        try {
            $driver = $this->config['driver'] ?? 'mysql';
            
            if ($driver === 'sqlite') {
                $dsn = "sqlite:{$this->config['database']}";
                $this->connection = new PDO($dsn, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
            } else {
                $dsn = "mysql:host={$this->config['host']};dbname={$this->config['database']};charset={$this->config['charset']}";
                
                $this->connection = new PDO($dsn, $this->config['username'], $this->config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->config['charset']}"
                ]);
            }
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Get default database configuration
     */
    private function getDefaultConfig(): array
    {
        return [
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'database' => $_ENV['DB_DATABASE'] ?? 'educore',
            'username' => $_ENV['DB_USERNAME'] ?? 'root',
            'password' => $_ENV['DB_PASSWORD'] ?? '',
            'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
            'port' => $_ENV['DB_PORT'] ?? 3306
        ];
    }

    /**
     * Prepare a statement
     */
    public function prepare(string $sql): \PDOStatement
    {
        return $this->connection->prepare($sql);
    }

    /**
     * Execute a query
     */
    public function query(string $sql): \PDOStatement
    {
        return $this->connection->query($sql);
    }

    /**
     * Execute a statement with parameters
     */
    public function execute(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Get last insert ID
     */
    public function lastInsertId(): string
    {
        return $this->connection->lastInsertId();
    }

    /**
     * Begin transaction
     */
    public function beginTransaction(): bool
    {
        return $this->connection->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit(): bool
    {
        return $this->connection->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback(): bool
    {
        return $this->connection->rollBack();
    }

    /**
     * Check if in transaction
     */
    public function inTransaction(): bool
    {
        return $this->connection->inTransaction();
    }

    /**
     * Get PDO connection
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    /**
     * Execute within transaction
     */
    public function transaction(callable $callback)
    {
        $this->beginTransaction();
        
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Insert record and return ID
     */
    public function insert(string $table, array $data): string
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->execute($sql, $data);
        
        return $this->lastInsertId();
    }

    /**
     * Update records
     */
    public function update(string $table, array $data, array $where): int
    {
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "{$column} = :{$column}";
        }
        
        $wheres = [];
        $bindings = $data;
        foreach ($where as $column => $value) {
            $wheres[] = "{$column} = :where_{$column}";
            $bindings["where_{$column}"] = $value;
        }
        
        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE " . implode(' AND ', $wheres);
        $stmt = $this->execute($sql, $bindings);
        
        return $stmt->rowCount();
    }

    /**
     * Delete records
     */
    public function delete(string $table, array $where): int
    {
        $wheres = [];
        foreach (array_keys($where) as $column) {
            $wheres[] = "{$column} = :{$column}";
        }
        
        $sql = "DELETE FROM {$table} WHERE " . implode(' AND ', $wheres);
        $stmt = $this->execute($sql, $where);
        
        return $stmt->rowCount();
    }

    /**
     * Check if table exists
     */
    public function tableExists(string $table): bool
    {
        $sql = "SHOW TABLES LIKE ?";
        $stmt = $this->execute($sql, [$table]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Get table columns
     */
    public function getTableColumns(string $table): array
    {
        $sql = "DESCRIBE {$table}";
        $stmt = $this->execute($sql);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Truncate table
     */
    public function truncate(string $table): bool
    {
        $sql = "TRUNCATE TABLE {$table}";
        return $this->execute($sql)->rowCount() >= 0;
    }

    /**
     * Get database statistics
     */
    public function getStats(): array
    {
        return [
            'active_connections' => self::$activeConnections,
            'pool_size' => array_sum(array_map('count', self::$connectionPool)),
            'max_connections' => self::$maxConnections
        ];
    }
}