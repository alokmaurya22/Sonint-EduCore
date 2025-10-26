<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\AuditTrail;
use App\Core\PerformanceMonitor;
use App\Core\ErrorTracker;

/**
 * Monitoring Controller
 * Provides monitoring dashboard and system health information
 */
class MonitoringController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        
        // Only allow admin users to access monitoring
        if (!$this->auth->isLoggedIn() || $this->auth->getUser()['role'] !== 'admin') {
            $this->redirect('/auth/login');
        }
    }
    
    /**
     * Main monitoring dashboard
     */
    public function index(): void
    {
        $data = [
            'title' => 'System Monitoring Dashboard',
            'system_metrics' => PerformanceMonitor::getSystemMetrics(),
            'performance_stats' => PerformanceMonitor::getStatistics(7),
            'error_stats' => ErrorTracker::getStatistics(7),
            'recent_audit_logs' => AuditTrail::getRecentLogs(null, 20)
        ];
        
        $this->view('monitoring/dashboard', $data);
    }
    
    /**
     * Performance monitoring page
     */
    public function performance(): void
    {
        $days = (int)($_GET['days'] ?? 7);
        
        $data = [
            'title' => 'Performance Monitoring',
            'days' => $days,
            'statistics' => PerformanceMonitor::getStatistics($days),
            'system_metrics' => PerformanceMonitor::getSystemMetrics(),
            'report' => PerformanceMonitor::generateReport($days)
        ];
        
        $this->view('monitoring/performance', $data);
    }
    
    /**
     * Error tracking page
     */
    public function errors(): void
    {
        $days = (int)($_GET['days'] ?? 7);
        
        $data = [
            'title' => 'Error Tracking',
            'days' => $days,
            'statistics' => ErrorTracker::getStatistics($days)
        ];
        
        $this->view('monitoring/errors', $data);
    }
    
    /**
     * Error details page
     */
    public function errorDetails(): void
    {
        $errorId = (int)($_GET['id'] ?? 0);
        
        if (!$errorId) {
            $this->redirect('/monitoring/errors');
        }
        
        $error = ErrorTracker::getErrorDetails($errorId);
        
        if (!$error) {
            $this->setFlash('error', 'Error not found');
            $this->redirect('/monitoring/errors');
        }
        
        $data = [
            'title' => 'Error Details',
            'error' => $error
        ];
        
        $this->view('monitoring/error-details', $data);
    }
    
    /**
     * Resolve error
     */
    public function resolveError(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/monitoring/errors');
        }
        
        $errorId = (int)($_POST['error_id'] ?? 0);
        $userId = $this->auth->getUser()['id'];
        
        if (ErrorTracker::resolveError($errorId, $userId)) {
            $this->setFlash('success', 'Error marked as resolved');
            AuditTrail::log($userId, 'ERROR_RESOLVED', 'error_logs', $errorId);
        } else {
            $this->setFlash('error', 'Failed to resolve error');
        }
        
        $this->redirect('/monitoring/errors');
    }
    
    /**
     * Audit trail page
     */
    public function auditTrail(): void
    {
        $page = (int)($_GET['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        $filters = [
            'user_id' => $_GET['user_id'] ?? null,
            'action' => $_GET['action'] ?? null,
            'table_name' => $_GET['table_name'] ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null,
            'school_id' => $this->auth->getUser()['school_id'] ?? null
        ];
        
        // Remove empty filters
        $filters = array_filter($filters);
        
        $logs = AuditTrail::searchLogs($filters, $limit, $offset);
        
        $data = [
            'title' => 'Audit Trail',
            'logs' => $logs,
            'filters' => $filters,
            'page' => $page,
            'limit' => $limit
        ];
        
        $this->view('monitoring/audit-trail', $data);
    }
    
    /**
     * System logs page
     */
    public function logs(): void
    {
        $logType = $_GET['type'] ?? 'app';
        $lines = (int)($_GET['lines'] ?? 100);
        
        $logFile = $this->getLogFile($logType);
        $logs = $this->readLogFile($logFile, $lines);
        
        $data = [
            'title' => 'System Logs',
            'log_type' => $logType,
            'logs' => $logs,
            'lines' => $lines,
            'available_logs' => $this->getAvailableLogs()
        ];
        
        $this->view('monitoring/logs', $data);
    }    

    /**
     * System health check API endpoint
     */
    public function healthCheck(): void
    {
        $health = [
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
            'checks' => []
        ];
        
        // Database check
        try {
            $this->db->query("SELECT 1");
            $health['checks']['database'] = ['status' => 'healthy', 'message' => 'Database connection OK'];
        } catch (\Exception $e) {
            $health['status'] = 'unhealthy';
            $health['checks']['database'] = ['status' => 'unhealthy', 'message' => $e->getMessage()];
        }
        
        // Disk space check
        $freeSpace = disk_free_space('.');
        $totalSpace = disk_total_space('.');
        $usagePercent = (($totalSpace - $freeSpace) / $totalSpace) * 100;
        
        if ($usagePercent > 90) {
            $health['status'] = 'warning';
            $health['checks']['disk_space'] = ['status' => 'warning', 'message' => 'Disk usage high: ' . round($usagePercent) . '%'];
        } else {
            $health['checks']['disk_space'] = ['status' => 'healthy', 'message' => 'Disk usage: ' . round($usagePercent) . '%'];
        }
        
        // Memory check
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->convertToBytes(ini_get('memory_limit'));
        $memoryPercent = ($memoryUsage / $memoryLimit) * 100;
        
        if ($memoryPercent > 80) {
            $health['status'] = 'warning';
            $health['checks']['memory'] = ['status' => 'warning', 'message' => 'Memory usage high: ' . round($memoryPercent) . '%'];
        } else {
            $health['checks']['memory'] = ['status' => 'healthy', 'message' => 'Memory usage: ' . round($memoryPercent) . '%'];
        }
        
        // Log directory check
        $logDir = APP_ROOT . '/app/logs/';
        if (!is_writable($logDir)) {
            $health['status'] = 'unhealthy';
            $health['checks']['logs'] = ['status' => 'unhealthy', 'message' => 'Log directory not writable'];
        } else {
            $health['checks']['logs'] = ['status' => 'healthy', 'message' => 'Log directory writable'];
        }
        
        // Upload directory check
        $uploadDir = APP_ROOT . '/public/uploads/';
        if (!is_writable($uploadDir)) {
            $health['status'] = 'unhealthy';
            $health['checks']['uploads'] = ['status' => 'unhealthy', 'message' => 'Upload directory not writable'];
        } else {
            $health['checks']['uploads'] = ['status' => 'healthy', 'message' => 'Upload directory writable'];
        }
        
        header('Content-Type: application/json');
        echo json_encode($health, JSON_PRETTY_PRINT);
    }
    
    /**
     * Clean old logs and metrics
     */
    public function cleanup(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/monitoring');
        }
        
        $userId = $this->auth->getUser()['id'];
        
        try {
            // Clean old logs
            Logger::cleanOldLogs(30);
            
            // Clean old audit logs
            AuditTrail::cleanOldLogs(365);
            
            // Clean old performance metrics
            PerformanceMonitor::cleanOldMetrics(30);
            
            // Clean old error logs
            ErrorTracker::cleanOldErrors(90);
            
            $this->setFlash('success', 'System cleanup completed successfully');
            AuditTrail::log($userId, 'SYSTEM_CLEANUP', null, null, null, ['action' => 'cleanup_old_data']);
            
        } catch (\Exception $e) {
            $this->setFlash('error', 'System cleanup failed: ' . $e->getMessage());
            Logger::error('System cleanup failed', ['error' => $e->getMessage()]);
        }
        
        $this->redirect('/monitoring');
    }
    
    /**
     * Export monitoring data
     */
    public function export(): void
    {
        $type = $_GET['type'] ?? 'performance';
        $days = (int)($_GET['days'] ?? 7);
        
        $userId = $this->auth->getUser()['id'];
        
        switch ($type) {
            case 'performance':
                $data = PerformanceMonitor::getStatistics($days);
                $filename = "performance_report_{$days}days_" . date('Y-m-d') . ".json";
                break;
                
            case 'errors':
                $data = ErrorTracker::getStatistics($days);
                $filename = "error_report_{$days}days_" . date('Y-m-d') . ".json";
                break;
                
            case 'audit':
                $data = AuditTrail::getRecentLogs(null, 1000);
                $filename = "audit_trail_" . date('Y-m-d') . ".json";
                break;
                
            default:
                $this->setFlash('error', 'Invalid export type');
                $this->redirect('/monitoring');
                return;
        }
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo json_encode($data, JSON_PRETTY_PRINT);
        
        AuditTrail::log($userId, 'DATA_EXPORT', null, null, null, [
            'type' => $type,
            'days' => $days,
            'filename' => $filename
        ]);
    }
    
    /**
     * Get log file path
     */
    private function getLogFile(string $type): string
    {
        $logDir = APP_ROOT . '/app/logs/';
        
        switch ($type) {
            case 'error':
                return $logDir . 'error.log';
            case 'warning':
                return $logDir . 'warning.log';
            case 'info':
                return $logDir . 'info.log';
            case 'debug':
                return $logDir . 'debug.log';
            case 'security':
                return $logDir . 'security.log';
            case 'performance':
                return $logDir . 'performance.log';
            case 'app':
            default:
                return $logDir . 'app-' . date('Y-m-d') . '.log';
        }
    }
    
    /**
     * Read log file
     */
    private function readLogFile(string $logFile, int $lines): array
    {
        if (!file_exists($logFile)) {
            return [];
        }
        
        $file = new \SplFileObject($logFile);
        $file->seek(PHP_INT_MAX);
        $totalLines = $file->key();
        
        $startLine = max(0, $totalLines - $lines);
        $logs = [];
        
        $file->seek($startLine);
        while (!$file->eof()) {
            $line = trim($file->current());
            if (!empty($line)) {
                $logs[] = $line;
            }
            $file->next();
        }
        
        return array_reverse($logs);
    }
    
    /**
     * Get available log files
     */
    private function getAvailableLogs(): array
    {
        return [
            'app' => 'Application Log',
            'error' => 'Error Log',
            'warning' => 'Warning Log',
            'info' => 'Info Log',
            'debug' => 'Debug Log',
            'security' => 'Security Log',
            'performance' => 'Performance Log'
        ];
    }
    
    /**
     * Convert size string to bytes
     */
    private function convertToBytes(string $size): int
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
}