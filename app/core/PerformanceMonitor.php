<?php

namespace App\Core;

/**
 * Performance Monitor
 * Tracks application performance metrics and identifies bottlenecks
 */
class PerformanceMonitor
{
    private static $instance = null;
    private $startTime;
    private $startMemory;
    private $checkpoints = [];
    private $queries = [];
    private $enabled;
    
    private function __construct()
    {
        $this->enabled = ($_ENV['PERFORMANCE_MONITORING'] ?? 'true') === 'true';
        $this->startTime = microtime(true);
        $this->startMemory = memory_get_usage(true);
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
     * Start monitoring a request
     */
    public static function startRequest(): void
    {
        if (!self::getInstance()->enabled) {
            return;
        }
        
        $instance = self::getInstance();
        $instance->startTime = microtime(true);
        $instance->startMemory = memory_get_usage(true);
        $instance->checkpoints = [];
        $instance->queries = [];
        
        // Log request start
        Logger::debug('Request started', [
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'memory_start' => $instance->startMemory
        ]);
    }
    
    /**
     * Add a checkpoint
     */
    public static function checkpoint(string $name, array $data = []): void
    {
        if (!self::getInstance()->enabled) {
            return;
        }
        
        $instance = self::getInstance();
        $currentTime = microtime(true);
        $currentMemory = memory_get_usage(true);
        
        $checkpoint = [
            'name' => $name,
            'time' => $currentTime,
            'duration' => ($currentTime - $instance->startTime) * 1000, // ms
            'memory' => $currentMemory,
            'memory_delta' => $currentMemory - $instance->startMemory,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $instance->checkpoints[] = $checkpoint;
        
        Logger::debug("Performance checkpoint: {$name}", $checkpoint);
    }
    
    /**
     * Track database query
     */
    public static function trackQuery(string $query, array $params = [], float $executionTime = 0): void
    {
        if (!self::getInstance()->enabled) {
            return;
        }
        
        $instance = self::getInstance();
        
        $queryData = [
            'query' => $query,
            'params' => $params,
            'execution_time' => $executionTime,
            'memory' => memory_get_usage(true),
            'timestamp' => microtime(true)
        ];
        
        $instance->queries[] = $queryData;
        
        // Log slow queries
        if ($executionTime > 100) { // Queries taking more than 100ms
            Logger::warning('Slow query detected', $queryData);
        }
        
        Logger::logQuery($query, $params, $executionTime);
    }
    
    /**
     * End request monitoring
     */
    public static function endRequest(): void
    {
        if (!self::getInstance()->enabled) {
            return;
        }
        
        $instance = self::getInstance();
        $endTime = microtime(true);
        $endMemory = memory_get_usage(true);
        $peakMemory = memory_get_peak_usage(true);
        
        $totalDuration = ($endTime - $instance->startTime) * 1000; // ms
        $memoryUsed = $endMemory - $instance->startMemory;
        
        $metrics = [
            'total_duration' => $totalDuration,
            'memory_used' => $memoryUsed,
            'peak_memory' => $peakMemory,
            'query_count' => count($instance->queries),
            'checkpoint_count' => count($instance->checkpoints),
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? ''
        ];
        
        // Calculate query statistics
        if (!empty($instance->queries)) {
            $queryTimes = array_column($instance->queries, 'execution_time');
            $metrics['total_query_time'] = array_sum($queryTimes);
            $metrics['avg_query_time'] = array_sum($queryTimes) / count($queryTimes);
            $metrics['max_query_time'] = max($queryTimes);
        }
        
        Logger::logPerformance('Request completed', $totalDuration, $metrics);
        
        // Log performance warnings
        if ($totalDuration > 2000) { // Requests taking more than 2 seconds
            Logger::warning('Slow request detected', $metrics);
        }
        
        if ($memoryUsed > 50 * 1024 * 1024) { // Using more than 50MB
            Logger::warning('High memory usage detected', $metrics);
        }
        
        // Store metrics for analysis
        self::storeMetrics($metrics);
    }
    
    /**
     * Store performance metrics
     */
    private static function storeMetrics(array $metrics): void
    {
        try {
            $db = Database::getInstance();
            
            // Create performance_metrics table if it doesn't exist
            $db->execute("
                CREATE TABLE IF NOT EXISTS performance_metrics (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    uri VARCHAR(255),
                    method VARCHAR(10),
                    duration DECIMAL(10,2),
                    memory_used INT,
                    peak_memory INT,
                    query_count INT,
                    total_query_time DECIMAL(10,2),
                    avg_query_time DECIMAL(10,2),
                    max_query_time DECIMAL(10,2),
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_uri (uri),
                    INDEX idx_duration (duration),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB
            ");
            
            $stmt = $db->prepare("
                INSERT INTO performance_metrics (
                    uri, method, duration, memory_used, peak_memory, 
                    query_count, total_query_time, avg_query_time, max_query_time
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $metrics['uri'],
                $metrics['method'],
                $metrics['total_duration'],
                $metrics['memory_used'],
                $metrics['peak_memory'],
                $metrics['query_count'],
                $metrics['total_query_time'] ?? 0,
                $metrics['avg_query_time'] ?? 0,
                $metrics['max_query_time'] ?? 0
            ]);
            
        } catch (\Exception $e) {
            Logger::error('Failed to store performance metrics', [
                'error' => $e->getMessage()
            ]);
        }
    }  
  
    /**
     * Get performance statistics
     */
    public static function getStatistics(int $days = 7): array
    {
        try {
            $db = Database::getInstance();
            
            $stmt = $db->prepare("
                SELECT 
                    COUNT(*) as total_requests,
                    AVG(duration) as avg_duration,
                    MAX(duration) as max_duration,
                    MIN(duration) as min_duration,
                    AVG(memory_used) as avg_memory,
                    MAX(memory_used) as max_memory,
                    AVG(query_count) as avg_queries,
                    MAX(query_count) as max_queries,
                    AVG(total_query_time) as avg_query_time
                FROM performance_metrics 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ");
            
            $stmt->execute([$days]);
            $stats = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            // Get slowest endpoints
            $stmt = $db->prepare("
                SELECT uri, method, AVG(duration) as avg_duration, COUNT(*) as request_count
                FROM performance_metrics 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY uri, method
                ORDER BY avg_duration DESC
                LIMIT 10
            ");
            
            $stmt->execute([$days]);
            $slowestEndpoints = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // Get most memory intensive endpoints
            $stmt = $db->prepare("
                SELECT uri, method, AVG(memory_used) as avg_memory, COUNT(*) as request_count
                FROM performance_metrics 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY uri, method
                ORDER BY avg_memory DESC
                LIMIT 10
            ");
            
            $stmt->execute([$days]);
            $memoryIntensive = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            return [
                'overview' => $stats,
                'slowest_endpoints' => $slowestEndpoints,
                'memory_intensive' => $memoryIntensive
            ];
            
        } catch (\Exception $e) {
            Logger::error('Failed to get performance statistics', [
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Get current system metrics
     */
    public static function getSystemMetrics(): array
    {
        $metrics = [
            'php_version' => PHP_VERSION,
            'memory_limit' => ini_get('memory_limit'),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'memory_usage_percent' => (memory_get_usage(true) / self::convertToBytes(ini_get('memory_limit'))) * 100,
            'server_load' => sys_getloadavg(),
            'disk_free_space' => disk_free_space('.'),
            'disk_total_space' => disk_total_space('.'),
            'opcache_enabled' => extension_loaded('opcache') && ini_get('opcache.enable'),
            'timestamp' => time()
        ];
        
        // Add OPcache statistics if available
        if ($metrics['opcache_enabled']) {
            $opcacheStats = opcache_get_status();
            if ($opcacheStats) {
                $metrics['opcache_hit_rate'] = $opcacheStats['opcache_statistics']['opcache_hit_rate'] ?? 0;
                $metrics['opcache_memory_usage'] = $opcacheStats['memory_usage'] ?? [];
            }
        }
        
        return $metrics;
    }
    
    /**
     * Convert size string to bytes
     */
    private static function convertToBytes(string $size): int
    {
        $size = trim($size);
        $last = strtolower($size[strlen($size) - 1]);
        $size = (int) $size;
        
        switch ($last) {
            case 'g':
                $size *= 1024;
            case 'm':
                $size *= 1024;
            case 'k':
                $size *= 1024;
        }
        
        return $size;
    }
    
    /**
     * Clean old performance metrics
     */
    public static function cleanOldMetrics(int $daysToKeep = 30): void
    {
        try {
            $db = Database::getInstance();
            
            $stmt = $db->prepare("
                DELETE FROM performance_metrics 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            ");
            
            $stmt->execute([$daysToKeep]);
            
            $deletedCount = $stmt->rowCount();
            Logger::info("Cleaned {$deletedCount} old performance metric entries");
            
        } catch (\Exception $e) {
            Logger::error('Failed to clean old performance metrics', [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Generate performance report
     */
    public static function generateReport(int $days = 7): array
    {
        $stats = self::getStatistics($days);
        $systemMetrics = self::getSystemMetrics();
        
        $report = [
            'period' => $days . ' days',
            'generated_at' => date('Y-m-d H:i:s'),
            'system_metrics' => $systemMetrics,
            'performance_stats' => $stats,
            'recommendations' => []
        ];
        
        // Generate recommendations based on metrics
        if (!empty($stats['overview'])) {
            $overview = $stats['overview'];
            
            if ($overview['avg_duration'] > 1000) {
                $report['recommendations'][] = 'Average response time is high (' . round($overview['avg_duration']) . 'ms). Consider optimizing slow endpoints.';
            }
            
            if ($overview['avg_memory'] > 50 * 1024 * 1024) {
                $report['recommendations'][] = 'High memory usage detected. Consider optimizing memory-intensive operations.';
            }
            
            if ($overview['avg_queries'] > 20) {
                $report['recommendations'][] = 'High number of database queries per request. Consider query optimization or caching.';
            }
        }
        
        if (!$systemMetrics['opcache_enabled']) {
            $report['recommendations'][] = 'OPcache is not enabled. Enable it for better performance.';
        }
        
        if ($systemMetrics['memory_usage_percent'] > 80) {
            $report['recommendations'][] = 'High memory usage (' . round($systemMetrics['memory_usage_percent']) . '%). Consider increasing memory limit or optimizing code.';
        }
        
        return $report;
    }
}