<?php

namespace App\Core;

/**
 * Error Tracking System
 * Captures, logs, and tracks application errors for debugging and monitoring
 */
class ErrorTracker
{
    private static $instance = null;
    private $enabled;
    private $db;
    
    private function __construct()
    {
        $this->enabled = ($_ENV['ERROR_TRACKING'] ?? 'true') === 'true';
        $this->db = Database::getInstance();
        $this->setupErrorHandlers();
        $this->createErrorTable();
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Setup error handlers
     */
    private function setupErrorHandlers(): void
    {
        if (!$this->enabled) {
            return;
        }
        
        // Set custom error handler
        set_error_handler([$this, 'handleError']);
        
        // Set custom exception handler
        set_exception_handler([$this, 'handleException']);
        
        // Set shutdown function to catch fatal errors
        register_shutdown_function([$this, 'handleShutdown']);
    }
    
    /**
     * Handle PHP errors
     */
    public function handleError(int $severity, string $message, string $file, int $line): bool
    {
        // Don't handle errors that are suppressed with @
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $errorType = $this->getErrorType($severity);
        
        $this->logError([
            'type' => 'PHP_ERROR',
            'severity' => $errorType,
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)
        ]);
        
        // Don't execute PHP internal error handler
        return true;
    }
    
    /**
     * Handle uncaught exceptions
     */
    public function handleException(\Throwable $exception): void
    {
        $this->logError([
            'type' => 'EXCEPTION',
            'severity' => 'CRITICAL',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTrace(),
            'exception_class' => get_class($exception)
        ]);
    }
    
    /**
     * Handle fatal errors
     */
    public function handleShutdown(): void
    {
        $error = error_get_last();
        
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $this->logError([
                'type' => 'FATAL_ERROR',
                'severity' => 'EMERGENCY',
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
                'trace' => []
            ]);
        }
    }
    
    /**
     * Log error to database and file
     */
    private function logError(array $errorData): void
    {
        try {
            // Generate error hash for deduplication
            $errorHash = md5($errorData['message'] . $errorData['file'] . $errorData['line']);
            
            // Check if this error already exists
            $stmt = $this->db->prepare("
                SELECT id, occurrence_count, last_occurrence 
                FROM error_logs 
                WHERE error_hash = ?
            ");
            $stmt->execute([$errorHash]);
            $existingError = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($existingError) {
                // Update existing error
                $stmt = $this->db->prepare("
                    UPDATE error_logs 
                    SET occurrence_count = occurrence_count + 1, 
                        last_occurrence = NOW(),
                        context = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    json_encode($this->getContext()),
                    $existingError['id']
                ]);
            } else {
                // Insert new error
                $stmt = $this->db->prepare("
                    INSERT INTO error_logs (
                        error_hash, type, severity, message, file, line, 
                        trace, context, user_id, ip_address, user_agent, 
                        url, occurrence_count, first_occurrence, last_occurrence
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())
                ");
                
                $stmt->execute([
                    $errorHash,
                    $errorData['type'],
                    $errorData['severity'],
                    $errorData['message'],
                    $errorData['file'],
                    $errorData['line'],
                    json_encode($errorData['trace']),
                    json_encode($this->getContext()),
                    $_SESSION['user_id'] ?? null,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    $_SERVER['HTTP_USER_AGENT'] ?? null,
                    $_SERVER['REQUEST_URI'] ?? null
                ]);
            }
            
            // Log to application logger
            $logLevel = $this->getLogLevel($errorData['severity']);
            Logger::log($logLevel, "Error tracked: {$errorData['message']}", [
                'file' => $errorData['file'],
                'line' => $errorData['line'],
                'type' => $errorData['type']
            ]);
            
        } catch (\Exception $e) {
            // Fallback to file logging if database fails
            error_log("ErrorTracker failed: " . $e->getMessage());
            error_log("Original error: " . json_encode($errorData));
        }
    } 
   
    /**
     * Create error logs table
     */
    private function createErrorTable(): void
    {
        try {
            $this->db->execute("
                CREATE TABLE IF NOT EXISTS error_logs (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    error_hash VARCHAR(32) UNIQUE NOT NULL,
                    type VARCHAR(50) NOT NULL,
                    severity VARCHAR(20) NOT NULL,
                    message TEXT NOT NULL,
                    file VARCHAR(500),
                    line INT,
                    trace JSON,
                    context JSON,
                    user_id INT,
                    ip_address VARCHAR(45),
                    user_agent TEXT,
                    url VARCHAR(500),
                    occurrence_count INT DEFAULT 1,
                    first_occurrence TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    last_occurrence TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    resolved BOOLEAN DEFAULT FALSE,
                    resolved_by INT,
                    resolved_at TIMESTAMP NULL,
                    INDEX idx_error_hash (error_hash),
                    INDEX idx_severity (severity),
                    INDEX idx_type (type),
                    INDEX idx_occurrence_count (occurrence_count),
                    INDEX idx_first_occurrence (first_occurrence),
                    INDEX idx_resolved (resolved)
                ) ENGINE=InnoDB
            ");
        } catch (\Exception $e) {
            error_log("Failed to create error_logs table: " . $e->getMessage());
        }
    }
    
    /**
     * Get error type from severity level
     */
    private function getErrorType(int $severity): string
    {
        switch ($severity) {
            case E_ERROR:
            case E_CORE_ERROR:
            case E_COMPILE_ERROR:
            case E_USER_ERROR:
                return 'ERROR';
            case E_WARNING:
            case E_CORE_WARNING:
            case E_COMPILE_WARNING:
            case E_USER_WARNING:
                return 'WARNING';
            case E_NOTICE:
            case E_USER_NOTICE:
                return 'NOTICE';
            case E_STRICT:
                return 'STRICT';
            case E_DEPRECATED:
            case E_USER_DEPRECATED:
                return 'DEPRECATED';
            default:
                return 'UNKNOWN';
        }
    }
    
    /**
     * Get log level from severity
     */
    private function getLogLevel(string $severity): int
    {
        switch ($severity) {
            case 'EMERGENCY':
                return Logger::EMERGENCY;
            case 'CRITICAL':
                return Logger::CRITICAL;
            case 'ERROR':
                return Logger::ERROR;
            case 'WARNING':
                return Logger::WARNING;
            case 'NOTICE':
                return Logger::NOTICE;
            default:
                return Logger::INFO;
        }
    }
    
    /**
     * Get context information
     */
    private function getContext(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? null,
            'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
            'query_string' => $_SERVER['QUERY_STRING'] ?? null,
            'post_data' => $_POST ?? [],
            'session_id' => session_id(),
            'timestamp' => time()
        ];
    }
    
    /**
     * Manually track an error
     */
    public static function trackError(string $message, array $context = [], string $severity = 'ERROR'): void
    {
        $instance = self::getInstance();
        
        if (!$instance->enabled) {
            return;
        }
        
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        $caller = $backtrace[0] ?? [];
        
        $instance->logError([
            'type' => 'MANUAL',
            'severity' => $severity,
            'message' => $message,
            'file' => $caller['file'] ?? 'unknown',
            'line' => $caller['line'] ?? 0,
            'trace' => $backtrace,
            'context' => $context
        ]);
    }
    
    /**
     * Get error statistics
     */
    public static function getStatistics(int $days = 7): array
    {
        try {
            $db = Database::getInstance();
            
            // Overall statistics
            $stmt = $db->prepare("
                SELECT 
                    COUNT(*) as total_errors,
                    COUNT(DISTINCT error_hash) as unique_errors,
                    SUM(occurrence_count) as total_occurrences,
                    AVG(occurrence_count) as avg_occurrences
                FROM error_logs 
                WHERE first_occurrence >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ");
            $stmt->execute([$days]);
            $overview = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            // Errors by severity
            $stmt = $db->prepare("
                SELECT severity, COUNT(*) as count, SUM(occurrence_count) as occurrences
                FROM error_logs 
                WHERE first_occurrence >= DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY severity
                ORDER BY occurrences DESC
            ");
            $stmt->execute([$days]);
            $bySeverity = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // Most frequent errors
            $stmt = $db->prepare("
                SELECT message, file, line, occurrence_count, severity, last_occurrence
                FROM error_logs 
                WHERE first_occurrence >= DATE_SUB(NOW(), INTERVAL ? DAY)
                ORDER BY occurrence_count DESC
                LIMIT 10
            ");
            $stmt->execute([$days]);
            $mostFrequent = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // Recent errors
            $stmt = $db->prepare("
                SELECT message, file, line, severity, last_occurrence, occurrence_count
                FROM error_logs 
                WHERE last_occurrence >= DATE_SUB(NOW(), INTERVAL ? DAY)
                ORDER BY last_occurrence DESC
                LIMIT 20
            ");
            $stmt->execute([$days]);
            $recent = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            return [
                'overview' => $overview,
                'by_severity' => $bySeverity,
                'most_frequent' => $mostFrequent,
                'recent' => $recent
            ];
            
        } catch (\Exception $e) {
            Logger::error('Failed to get error statistics', [
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Mark error as resolved
     */
    public static function resolveError(int $errorId, int $userId): bool
    {
        try {
            $db = Database::getInstance();
            
            $stmt = $db->prepare("
                UPDATE error_logs 
                SET resolved = TRUE, resolved_by = ?, resolved_at = NOW()
                WHERE id = ?
            ");
            
            $result = $stmt->execute([$userId, $errorId]);
            
            if ($result) {
                Logger::info("Error {$errorId} marked as resolved by user {$userId}");
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Logger::error('Failed to resolve error', [
                'error_id' => $errorId,
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    /**
     * Clean old error logs
     */
    public static function cleanOldErrors(int $daysToKeep = 90): void
    {
        try {
            $db = Database::getInstance();
            
            $stmt = $db->prepare("
                DELETE FROM error_logs 
                WHERE first_occurrence < DATE_SUB(NOW(), INTERVAL ? DAY)
                AND resolved = TRUE
            ");
            
            $stmt->execute([$daysToKeep]);
            
            $deletedCount = $stmt->rowCount();
            Logger::info("Cleaned {$deletedCount} old resolved error entries");
            
        } catch (\Exception $e) {
            Logger::error('Failed to clean old error logs', [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Get error details
     */
    public static function getErrorDetails(int $errorId): ?array
    {
        try {
            $db = Database::getInstance();
            
            $stmt = $db->prepare("
                SELECT el.*, u.username as resolved_by_username
                FROM error_logs el
                LEFT JOIN users u ON el.resolved_by = u.id
                WHERE el.id = ?
            ");
            
            $stmt->execute([$errorId]);
            $error = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($error) {
                $error['trace'] = json_decode($error['trace'], true);
                $error['context'] = json_decode($error['context'], true);
            }
            
            return $error ?: null;
            
        } catch (\Exception $e) {
            Logger::error('Failed to get error details', [
                'error_id' => $errorId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
}