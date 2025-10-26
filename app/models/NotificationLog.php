<?php

namespace App\Models;

use App\Core\Model;

/**
 * NotificationLog Model
 * Tracks notification delivery status and history
 */
class NotificationLog extends Model
{
    protected $table = 'notification_logs';
    
    protected $fillable = [
        'user_id',
        'notification_type',
        'delivery_method',
        'recipient',
        'subject',
        'message',
        'status',
        'error_message',
        'reference_id',
        'reference_type',
        'school_id',
        'sent_at',
        'delivered_at'
    ];

    protected $guarded = [
        'id',
        'created_at'
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_SENT = 'sent';
    const STATUS_FAILED = 'failed';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_BOUNCED = 'bounced';

    // Delivery method constants
    const METHOD_EMAIL = 'email';
    const METHOD_SMS = 'sms';
    const METHOD_PUSH = 'push';

    /**
     * Get associated user
     */
    public function user(): ?User
    {
        return $this->user_id ? User::find($this->user_id) : null;
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if notification was successfully sent
     */
    public function isSent(): bool
    {
        return in_array($this->status, [self::STATUS_SENT, self::STATUS_DELIVERED]);
    }

    /**
     * Check if notification failed
     */
    public function isFailed(): bool
    {
        return in_array($this->status, [self::STATUS_FAILED, self::STATUS_BOUNCED]);
    }

    /**
     * Mark as sent
     */
    public function markAsSent(): bool
    {
        $this->status = self::STATUS_SENT;
        $this->sent_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * Mark as delivered
     */
    public function markAsDelivered(): bool
    {
        $this->status = self::STATUS_DELIVERED;
        $this->delivered_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * Mark as failed
     */
    public function markAsFailed(string $errorMessage = ''): bool
    {
        $this->status = self::STATUS_FAILED;
        $this->error_message = $errorMessage;
        return $this->save();
    }

    /**
     * Log a notification
     */
    public static function logNotification(array $data): self
    {
        return static::create([
            'user_id' => $data['user_id'] ?? null,
            'notification_type' => $data['notification_type'],
            'delivery_method' => $data['delivery_method'],
            'recipient' => $data['recipient'],
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'status' => $data['status'] ?? self::STATUS_PENDING,
            'reference_id' => $data['reference_id'] ?? null,
            'reference_type' => $data['reference_type'] ?? null,
            'school_id' => $data['school_id']
        ]);
    }

    /**
     * Get notification logs for a user
     */
    public static function getLogsForUser(int $userId, int $limit = 50): array
    {
        return static::where('user_id', $userId)
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Get notification logs for a school
     */
    public static function getLogsForSchool(int $schoolId, array $filters = [], int $limit = 100): array
    {
        $query = static::where('school_id', $schoolId);
        
        if (!empty($filters['notification_type'])) {
            $query->where('notification_type', $filters['notification_type']);
        }
        
        if (!empty($filters['delivery_method'])) {
            $query->where('delivery_method', $filters['delivery_method']);
        }
        
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        
        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }
        
        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }
        
        return $query->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Get delivery statistics
     */
    public static function getDeliveryStats(int $schoolId, string $period = '30 days'): array
    {
        $instance = new static();
        $startDate = date('Y-m-d H:i:s', strtotime("-{$period}"));
        
        $sql = "SELECT 
                    notification_type,
                    delivery_method,
                    status,
                    COUNT(*) as count
                FROM {$instance->table} 
                WHERE school_id = ? AND created_at >= ?
                GROUP BY notification_type, delivery_method, status";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $startDate]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get success rate statistics
     */
    public static function getSuccessRateStats(int $schoolId, string $period = '30 days'): array
    {
        $instance = new static();
        $startDate = date('Y-m-d H:i:s', strtotime("-{$period}"));
        
        $sql = "SELECT 
                    notification_type,
                    delivery_method,
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ('sent', 'delivered') THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN status IN ('failed', 'bounced') THEN 1 ELSE 0 END) as failed,
                    ROUND(
                        (SUM(CASE WHEN status IN ('sent', 'delivered') THEN 1 ELSE 0 END) / COUNT(*)) * 100, 
                        2
                    ) as success_rate
                FROM {$instance->table} 
                WHERE school_id = ? AND created_at >= ?
                GROUP BY notification_type, delivery_method";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $startDate]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get daily notification counts
     */
    public static function getDailyCounts(int $schoolId, int $days = 30): array
    {
        $instance = new static();
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        
        $sql = "SELECT 
                    DATE(created_at) as date,
                    notification_type,
                    delivery_method,
                    COUNT(*) as count
                FROM {$instance->table} 
                WHERE school_id = ? AND DATE(created_at) >= ?
                GROUP BY DATE(created_at), notification_type, delivery_method
                ORDER BY date DESC";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $startDate]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get failed notifications for retry
     */
    public static function getFailedNotifications(int $schoolId, int $limit = 100): array
    {
        return static::where('school_id', $schoolId)
                    ->where('status', self::STATUS_FAILED)
                    ->orderBy('created_at', 'ASC')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Clean up old logs
     */
    public static function cleanupOldLogs(int $schoolId, int $daysToKeep = 90): int
    {
        $instance = new static();
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysToKeep} days"));
        
        $sql = "DELETE FROM {$instance->table} 
                WHERE school_id = ? AND created_at < ?";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $cutoffDate]);
        
        return $stmt->rowCount();
    }

    /**
     * Get notification volume by hour
     */
    public static function getHourlyVolume(int $schoolId, string $date): array
    {
        $instance = new static();
        
        $sql = "SELECT 
                    HOUR(created_at) as hour,
                    COUNT(*) as count
                FROM {$instance->table} 
                WHERE school_id = ? AND DATE(created_at) = ?
                GROUP BY HOUR(created_at)
                ORDER BY hour";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $date]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get top recipients by notification count
     */
    public static function getTopRecipients(int $schoolId, int $limit = 10, string $period = '30 days'): array
    {
        $instance = new static();
        $startDate = date('Y-m-d H:i:s', strtotime("-{$period}"));
        
        $sql = "SELECT 
                    recipient,
                    delivery_method,
                    COUNT(*) as notification_count,
                    SUM(CASE WHEN status IN ('sent', 'delivered') THEN 1 ELSE 0 END) as successful_count
                FROM {$instance->table} 
                WHERE school_id = ? AND created_at >= ?
                GROUP BY recipient, delivery_method
                ORDER BY notification_count DESC
                LIMIT ?";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId, $startDate, $limit]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Validate notification log data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'notification_type' => 'required|in:homework,notice,fee,exam,attendance',
            'delivery_method' => 'required|in:email,sms,push',
            'recipient' => 'required|string|max:255',
            'message' => 'required|string',
            'status' => 'in:pending,sent,failed,delivered,bounced',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Get available statuses
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_SENT => 'Sent',
            self::STATUS_FAILED => 'Failed',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_BOUNCED => 'Bounced'
        ];
    }

    /**
     * Get available delivery methods
     */
    public static function getDeliveryMethods(): array
    {
        return [
            self::METHOD_EMAIL => 'Email',
            self::METHOD_SMS => 'SMS',
            self::METHOD_PUSH => 'Push Notification'
        ];
    }
}