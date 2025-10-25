<?php

namespace App\Core;

use App\Core\Database;
use Exception;

/**
 * Database Migration System
 * Handles database schema versioning and migration execution
 */
class Migration
{
    private $db;
    private $migrationsTable = 'migrations';
    private $migrationsPath;

    public function __construct(Database $database = null)
    {
        $this->db = $database ?? Database::getInstance();
        $this->migrationsPath = APP_ROOT . '/database/migrations';
        $this->createMigrationsTable();
    }

    /**
     * Create migrations tracking table
     */
    private function createMigrationsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->migrationsTable} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            batch INT NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB";

        $this->db->execute($sql);
    }

    /**
     * Run pending migrations
     */
    public function migrate(): array
    {
        $executed = [];
        $pendingMigrations = $this->getPendingMigrations();
        
        if (empty($pendingMigrations)) {
            return ['message' => 'No pending migrations'];
        }

        $batch = $this->getNextBatchNumber();

        foreach ($pendingMigrations as $migration) {
            try {
                $this->executeMigration($migration, $batch);
                $executed[] = $migration;
                echo "Migrated: {$migration}\n";
            } catch (Exception $e) {
                echo "Failed to migrate {$migration}: " . $e->getMessage() . "\n";
                break;
            }
        }

        return [
            'executed' => $executed,
            'batch' => $batch
        ];
    }

    /**
     * Rollback migrations
     */
    public function rollback(int $steps = 1): array
    {
        $rolledBack = [];
        $migrationsToRollback = $this->getMigrationsToRollback($steps);

        foreach ($migrationsToRollback as $migration) {
            try {
                $this->rollbackMigration($migration);
                $rolledBack[] = $migration;
                echo "Rolled back: {$migration}\n";
            } catch (Exception $e) {
                echo "Failed to rollback {$migration}: " . $e->getMessage() . "\n";
                break;
            }
        }

        return ['rolled_back' => $rolledBack];
    }

    /**
     * Get pending migrations
     */
    private function getPendingMigrations(): array
    {
        $allMigrations = $this->getAllMigrationFiles();
        $executedMigrations = $this->getExecutedMigrations();
        
        return array_diff($allMigrations, $executedMigrations);
    }

    /**
     * Get all migration files
     */
    private function getAllMigrationFiles(): array
    {
        $files = glob($this->migrationsPath . '/*.php');
        $migrations = [];

        foreach ($files as $file) {
            $migrations[] = basename($file, '.php');
        }

        sort($migrations);
        return $migrations;
    }

    /**
     * Get executed migrations
     */
    private function getExecutedMigrations(): array
    {
        $stmt = $this->db->execute("SELECT migration FROM {$this->migrationsTable} ORDER BY migration");
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * Execute a migration
     */
    private function executeMigration(string $migration, int $batch): void
    {
        $migrationFile = $this->migrationsPath . '/' . $migration . '.php';
        
        if (!file_exists($migrationFile)) {
            throw new Exception("Migration file not found: {$migrationFile}");
        }

        // Include migration file and execute up method
        $migrationClass = require $migrationFile;
        
        if (!is_callable([$migrationClass, 'up'])) {
            throw new Exception("Migration {$migration} must have an 'up' method");
        }

        $this->db->transaction(function() use ($migrationClass, $migration, $batch) {
            $migrationClass->up($this->db);
            
            // Record migration execution
            $this->db->execute(
                "INSERT INTO {$this->migrationsTable} (migration, batch) VALUES (?, ?)",
                [$migration, $batch]
            );
        });
    }

    /**
     * Rollback a migration
     */
    private function rollbackMigration(string $migration): void
    {
        $migrationFile = $this->migrationsPath . '/' . $migration . '.php';
        
        if (!file_exists($migrationFile)) {
            throw new Exception("Migration file not found: {$migrationFile}");
        }

        // Include migration file and execute down method
        $migrationClass = require $migrationFile;
        
        if (!is_callable([$migrationClass, 'down'])) {
            throw new Exception("Migration {$migration} must have a 'down' method");
        }

        $this->db->transaction(function() use ($migrationClass, $migration) {
            $migrationClass->down($this->db);
            
            // Remove migration record
            $this->db->execute(
                "DELETE FROM {$this->migrationsTable} WHERE migration = ?",
                [$migration]
            );
        });
    }

    /**
     * Get next batch number
     */
    private function getNextBatchNumber(): int
    {
        $stmt = $this->db->execute("SELECT MAX(batch) as max_batch FROM {$this->migrationsTable}");
        $result = $stmt->fetch();
        
        return ($result['max_batch'] ?? 0) + 1;
    }

    /**
     * Get migrations to rollback
     */
    private function getMigrationsToRollback(int $steps): array
    {
        $stmt = $this->db->execute(
            "SELECT migration FROM {$this->migrationsTable} 
             ORDER BY batch DESC, migration DESC 
             LIMIT ?",
            [$steps]
        );
        
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    /**
     * Get migration status
     */
    public function status(): array
    {
        $allMigrations = $this->getAllMigrationFiles();
        $executedMigrations = $this->getExecutedMigrations();
        $pendingMigrations = array_diff($allMigrations, $executedMigrations);

        return [
            'total' => count($allMigrations),
            'executed' => count($executedMigrations),
            'pending' => count($pendingMigrations),
            'pending_list' => array_values($pendingMigrations)
        ];
    }
}