<?php

namespace App\Core;

/**
 * Audit Trail System
 * Tracks user actions and system events for compliance and security
 */
class AuditTrail
{
    private static $instance = null;
    private $db;
    
    private function __construct()
    {
        $this->db = Database::getInstance();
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
     * Log user action to audit trail
     */
    public static function log(
        ?int $userId,
        string $action,
        ?string $tableName = null,
        ?int $recordId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $schoolId = null
    ): void {
        $instance = self::getInstance();
        
        try {
            $stmt = $instance->db->prepare("
                INSERT INTO audit_logs (
                    user_id, action, table_name, record_id, old_values, 
                    new_values, ip_address, user_agent, school_id, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $userId,
                $action,
                $tableName,
                $recordId,
                $oldValues ? json_encode($oldValues) : null,
                $newValues ? json_encode($newValues) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
                $schoolId
            ]);
            
            // Also log to application logger
            Logger::logUserAction($userId ?? 0, $action, [
                'table' => $tableName,
                'record_id' => $recordId,
                'school_id' => $schoolId
            ]);
            
        } catch (\Exception $e) {
            Logger::error('Failed to write audit log', [
                'error' => $e->getMessage(),
                'action' => $action,
                'user_id' => $userId
            ]);
        }
    }
    
    /**
     * Log login attempt
     */
    public static function logLogin(string $username, bool $success, ?int $userId = null, ?string $reason = null): void
    {
        $action = $success ? 'LOGIN_SUCCESS' : 'LOGIN_FAILED';
        $details = [
            'username' => $username,
            'success' => $success
        ];
        
        if ($reason) {
            $details['reason'] = $reason;
        }
        
        self::log($userId, $action, 'users', $userId, null, $details);
        
        // Log security event for failed logins
        if (!$success) {
            Logger::logSecurityEvent('Failed login attempt', [
                'username' => $username,
                'reason' => $reason
            ]);
        }
    }
    
    /**
     * Log logout
     */
    public static function logLogout(int $userId): void
    {
        self::log($userId, 'LOGOUT', 'users', $userId);
    }
    
    /**
     * Log data creation
     */
    public static function logCreate(int $userId, string $tableName, int $recordId, array $data, ?int $schoolId = null): void
    {
        self::log($userId, 'CREATE', $tableName, $recordId, null, $data, $schoolId);
    }
    
    /**
     * Log data update
     */
    public static function logUpdate(int $userId, string $tableName, int $recordId, array $oldData, array $newData, ?int $schoolId = null): void
    {
        // Only log changed fields
        $changes = [];
        foreach ($newData as $key => $value) {
            if (!isset($oldData[$key]) || $oldData[$key] !== $value) {
                $changes[$key] = $value;
            }
        }
        
        if (!empty($changes)) {
            self::log($userId, 'UPDATE', $tableName, $recordId, $oldData, $changes, $schoolId);
        }
    }
    
    /**
     * Log data deletion
     */
    public static function logDelete(int $userId, string $tableName, int $recordId, array $data, ?int $schoolId = null): void
    {
        self::log($userId, 'DELETE', $tableName, $recordId, $data, null, $schoolId);
    }  
  
    /**
     * Log file upload
     */
    public static function logFileUpload(int $userId, string $filename, string $originalName, int $size, ?int $schoolId = null): void
    {
        self::log($userId, 'FILE_UPLOAD', 'files', null, null, [
            'filename' => $filename,
            'original_name' => $originalName,
            'size' => $size
        ], $schoolId);
    }
    
    /**
     * Log file deletion
     */
    public static function logFileDelete(int $userId, string $filename, ?int $schoolId = null): void
    {
        self::log($userId, 'FILE_DELETE', 'files', null, [
            'filename' => $filename
        ], null, $schoolId);
    }
    
    /**
     * Log permission change
     */
    public static function logPermissionChange(int $userId, int $targetUserId, array $oldPermissions, array $newPermissions, ?int $schoolId = null): void
    {
        self::log($userId, 'PERMISSION_CHANGE', 'users', $targetUserId, $oldPermissions, $newPermissions, $schoolId);
    }
    
    /**
     * Log configuration change
     */
    public static function logConfigChange(int $userId, string $setting, $oldValue, $newValue, ?int $schoolId = null): void
    {
        self::log($userId, 'CONFIG_CHANGE', 'settings', null, [
            'setting' => $setting,
            'old_value' => $oldValue
        ], [
            'setting' => $setting,
            'new_value' => $newValue
        ], $schoolId);
    }
    
    /**
     * Log payment transaction
     */
    public static function logPayment(int $userId, int $transactionId, string $action, array $details, ?int $schoolId = null): void
    {
        self::log($userId, 'PAYMENT_' . strtoupper($action), 'transactions', $transactionId, null, $details, $schoolId);
    }
    
    /**
     * Log bulk operation
     */
    public static function logBulkOperation(int $userId, string $operation, string $tableName, int $recordCount, array $details = [], ?int $schoolId = null): void
    {
        self::log($userId, 'BULK_' . strtoupper($operation), $tableName, null, null, array_merge([
            'record_count' => $recordCount
        ], $details), $schoolId);
    }
    
    /**
     * Get audit logs for a user
     */
    public static function getUserLogs(int $userId, int $limit = 100, int $offset = 0): array
    {
        $instance = self::getInstance();
        
        $stmt = $instance->db->prepare("
            SELECT * FROM audit_logs 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get audit logs for a record
     */
    public static function getRecordLogs(string $tableName, int $recordId, int $limit = 50): array
    {
        $instance = self::getInstance();
        
        $stmt = $instance->db->prepare("
            SELECT al.*, u.username 
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE al.table_name = ? AND al.record_id = ?
            ORDER BY al.created_at DESC 
            LIMIT ?
        ");
        
        $stmt->execute([$tableName, $recordId, $limit]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Get recent audit logs
     */
    public static function getRecentLogs(int $schoolId = null, int $limit = 100): array
    {
        $instance = self::getInstance();
        
        $sql = "
            SELECT al.*, u.username 
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
        ";
        
        $params = [];
        if ($schoolId !== null) {
            $sql .= " WHERE al.school_id = ?";
            $params[] = $schoolId;
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ?";
        $params[] = $limit;
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Search audit logs
     */
    public static function searchLogs(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $instance = self::getInstance();
        
        $sql = "
            SELECT al.*, u.username 
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE 1=1
        ";
        
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND al.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['action'])) {
            $sql .= " AND al.action LIKE ?";
            $params[] = '%' . $filters['action'] . '%';
        }
        
        if (!empty($filters['table_name'])) {
            $sql .= " AND al.table_name = ?";
            $params[] = $filters['table_name'];
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND al.created_at >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND al.created_at <= ?";
            $params[] = $filters['date_to'];
        }
        
        if (!empty($filters['school_id'])) {
            $sql .= " AND al.school_id = ?";
            $params[] = $filters['school_id'];
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Clean old audit logs
     */
    public static function cleanOldLogs(int $daysToKeep = 365): void
    {
        $instance = self::getInstance();
        
        $stmt = $instance->db->prepare("
            DELETE FROM audit_logs 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
        ");
        
        $stmt->execute([$daysToKeep]);
        
        $deletedCount = $stmt->rowCount();
        Logger::info("Cleaned {$deletedCount} old audit log entries");
    }
}