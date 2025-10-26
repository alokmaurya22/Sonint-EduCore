<?php

namespace App\Core;

/**
 * Application Logger
 * Provides comprehensive logging functionality with different log levels
 */
class Logger
{
    const EMERGENCY = 0;
    const ALERT = 1;
    const CRITICAL = 2;
    const ERROR = 3;
    const WARNING = 4;
    const NOTICE = 5;
    const INFO = 6;
    const DEBUG = 7;
    
    private static $instance = null;
    private $logPath;
    private $logLevel;
    private $logLevels = [
        0 => 'EMERGENCY',
        1 => 'ALERT',
        2 => 'CRITICAL',
        3 => 'ERROR',
        4 => 'WARNING',
        5 => 'NOTICE',
        6 => 'INFO',
        7 => 'DEBUG'
    ];
    
    private function __construct()
    {
        $this->logPath = APP_ROOT . '/app/logs/';
        $this->logLevel = $_ENV['LOG_LEVEL'] ?? self::INFO;
        
        // Create logs directory if it doesn't exist
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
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
     * Log emergency message
     */
    public static function emergency(string $message, array $context = []): void
    {
        self::getInstance()->log(self::EMERGENCY, $message, $context);
    }
    
    /**
     * Log alert message
     */
    public static function alert(string $message, array $context = []): void
    {
        self::getInstance()->log(self::ALERT, $message, $context);
    }
    
    /**
     * Log critical message
     */
    public static function critical(string $message, array $context = []): void
    {
        self::getInstance()->log(self::CRITICAL, $message, $context);
    }
    
    /**
     * Log error message
     */
    public static function error(string $message, array $context = []): void
    {
        self::getInstance()->log(self::ERROR, $message, $context);
    }
    
    /**
     * Log warning message
     */
    public static function warning(string $message, array $context = []): void
    {
        self::getInstance()->log(self::WARNING, $message, $context);
    }
    
    /**
     * Log notice message
     */
    public static function notice(string $message, array $context = []): void
    {
        self::getInstance()->log(self::NOTICE, $message, $context);
    }
    
    /**
     * Log info message
     */
    public static function info(string $message, array $context = []): void
    {
        self::getInstance()->log(self::INFO, $message, $context);
    }
    
    /**
     * Log debug message
     */
    public static function debug(string $message, array $context = []): void
    {
        self::getInstance()->log(self::DEBUG, $message, $context);
    }    
   
 /**
     * Log message with specified level
     */
    public function log(int $level, string $message, array $context = []): void
    {
        // Check if log level should be logged
        if ($level > $this->logLevel) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $levelName = $this->logLevels[$level] ?? 'UNKNOWN';
        $contextString = !empty($context) ? ' ' . json_encode($context) : '';
        
        // Format log entry
        $logEntry = sprintf(
            "[%s] %s: %s%s%s",
            $timestamp,
            $levelName,
            $message,
            $contextString,
            PHP_EOL
        );
        
        // Write to appropriate log file
        $logFile = $this->getLogFile($level);
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Also write to daily log
        $dailyLogFile = $this->logPath . 'app-' . date('Y-m-d') . '.log';
        file_put_contents($dailyLogFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // For critical errors, also log to system error log
        if ($level <= self::CRITICAL) {
            error_log("Smart School ERP [{$levelName}]: {$message}");
        }
    }
    
    /**
     * Get appropriate log file for level
     */
    private function getLogFile(int $level): string
    {
        switch ($level) {
            case self::EMERGENCY:
            case self::ALERT:
            case self::CRITICAL:
            case self::ERROR:
                return $this->logPath . 'error.log';
            case self::WARNING:
                return $this->logPath . 'warning.log';
            case self::NOTICE:
            case self::INFO:
                return $this->logPath . 'info.log';
            case self::DEBUG:
                return $this->logPath . 'debug.log';
            default:
                return $this->logPath . 'app.log';
        }
    }
    
    /**
     * Log database query
     */
    public static function logQuery(string $query, array $params = [], float $executionTime = 0): void
    {
        $context = [
            'query' => $query,
            'params' => $params,
            'execution_time' => $executionTime . 'ms'
        ];
        
        self::debug('Database query executed', $context);
        
        // Log slow queries separately
        if ($executionTime > 1000) { // Queries taking more than 1 second
            self::warning('Slow query detected', $context);
        }
    }
    
    /**
     * Log user action
     */
    public static function logUserAction(int $userId, string $action, array $details = []): void
    {
        $context = [
            'user_id' => $userId,
            'action' => $action,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        self::info('User action', $context);
    }
    
    /**
     * Log security event
     */
    public static function logSecurityEvent(string $event, array $details = []): void
    {
        $context = [
            'event' => $event,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'timestamp' => time()
        ];
        
        self::warning('Security event', $context);
        
        // Write to separate security log
        $securityLogFile = self::getInstance()->logPath . 'security.log';
        $logEntry = sprintf(
            "[%s] SECURITY: %s %s%s",
            date('Y-m-d H:i:s'),
            $event,
            json_encode($context),
            PHP_EOL
        );
        file_put_contents($securityLogFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Log performance metrics
     */
    public static function logPerformance(string $operation, float $duration, array $metrics = []): void
    {
        $context = [
            'operation' => $operation,
            'duration' => $duration . 'ms',
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'metrics' => $metrics
        ];
        
        self::info('Performance metric', $context);
        
        // Write to separate performance log
        $performanceLogFile = self::getInstance()->logPath . 'performance.log';
        $logEntry = sprintf(
            "[%s] PERFORMANCE: %s took %sms %s%s",
            date('Y-m-d H:i:s'),
            $operation,
            $duration,
            json_encode($context),
            PHP_EOL
        );
        file_put_contents($performanceLogFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Clean old log files
     */
    public static function cleanOldLogs(int $daysToKeep = 30): void
    {
        $logPath = self::getInstance()->logPath;
        $files = glob($logPath . '*.log');
        $cutoffTime = time() - ($daysToKeep * 24 * 60 * 60);
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
                self::info("Cleaned old log file: " . basename($file));
            }
        }
    }
}