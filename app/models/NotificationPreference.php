<?php

namespace App\Models;

use App\Core\Model;

/**
 * NotificationPreference Model
 * Manages user notification preferences for different types of notifications
 */
class NotificationPreference extends Model
{
    protected $table = 'notification_preferences';
    
    protected $fillable = [
        'user_id',
        'notification_type',
        'email_enabled',
        'sms_enabled',
        'push_enabled',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    // Notification type constants
    const TYPE_HOMEWORK = 'homework';
    const TYPE_NOTICE = 'notice';
    const TYPE_FEE = 'fee';
    const TYPE_EXAM = 'exam';
    const TYPE_ATTENDANCE = 'attendance';

    /**
     * Get associated user
     */
    public function user(): ?User
    {
        return User::find($this->user_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if email notifications are enabled
     */
    public function isEmailEnabled(): bool
    {
        return (bool) $this->email_enabled;
    }

    /**
     * Check if SMS notifications are enabled
     */
    public function isSmsEnabled(): bool
    {
        return (bool) $this->sms_enabled;
    }

    /**
     * Check if push notifications are enabled
     */
    public function isPushEnabled(): bool
    {
        return (bool) $this->push_enabled;
    }

    /**
     * Get preferences for a user
     */
    public static function getPreferencesForUser(int $userId): array
    {
        $preferences = static::where('user_id', $userId)->get();
        
        $result = [];
        foreach ($preferences as $pref) {
            $result[$pref->notification_type] = [
                'email' => $pref->isEmailEnabled(),
                'sms' => $pref->isSmsEnabled(),
                'push' => $pref->isPushEnabled()
            ];
        }
        
        return $result;
    }

    /**
     * Update preferences for a user
     */
    public static function updatePreferencesForUser(int $userId, int $schoolId, array $preferences): void
    {
        foreach ($preferences as $type => $settings) {
            $preference = static::where('user_id', $userId)
                               ->where('notification_type', $type)
                               ->first();
            
            if ($preference) {
                $preference->email_enabled = $settings['email'] ?? true;
                $preference->sms_enabled = $settings['sms'] ?? true;
                $preference->push_enabled = $settings['push'] ?? true;
                $preference->save();
            } else {
                static::create([
                    'user_id' => $userId,
                    'notification_type' => $type,
                    'email_enabled' => $settings['email'] ?? true,
                    'sms_enabled' => $settings['sms'] ?? true,
                    'push_enabled' => $settings['push'] ?? true,
                    'school_id' => $schoolId
                ]);
            }
        }
    }

    /**
     * Create default preferences for a new user
     */
    public static function createDefaultPreferences(int $userId, int $schoolId): void
    {
        $types = [
            self::TYPE_HOMEWORK,
            self::TYPE_NOTICE,
            self::TYPE_FEE,
            self::TYPE_EXAM,
            self::TYPE_ATTENDANCE
        ];
        
        foreach ($types as $type) {
            static::create([
                'user_id' => $userId,
                'notification_type' => $type,
                'email_enabled' => true,
                'sms_enabled' => true,
                'push_enabled' => true,
                'school_id' => $schoolId
            ]);
        }
    }

    /**
     * Check if user should receive notification via specific method
     */
    public static function shouldReceiveNotification(int $userId, string $type, string $method): bool
    {
        $preference = static::where('user_id', $userId)
                           ->where('notification_type', $type)
                           ->first();
        
        if (!$preference) {
            return true; // Default to enabled if no preference found
        }
        
        switch ($method) {
            case 'email':
                return $preference->isEmailEnabled();
            case 'sms':
                return $preference->isSmsEnabled();
            case 'push':
                return $preference->isPushEnabled();
            default:
                return false;
        }
    }

    /**
     * Get users who should receive notifications for a specific type and method
     */
    public static function getUsersForNotification(int $schoolId, string $type, string $method): array
    {
        $column = $method . '_enabled';
        
        $preferences = static::where('school_id', $schoolId)
                            ->where('notification_type', $type)
                            ->where($column, true)
                            ->get();
        
        $userIds = array_column($preferences, 'user_id');
        
        if (empty($userIds)) {
            return [];
        }
        
        return User::whereIn('id', $userIds)
                  ->where('is_active', true)
                  ->get();
    }

    /**
     * Get notification statistics for a school
     */
    public static function getStatistics(int $schoolId): array
    {
        $instance = new static();
        $sql = "SELECT 
                    notification_type,
                    COUNT(*) as total_users,
                    SUM(CASE WHEN email_enabled = 1 THEN 1 ELSE 0 END) as email_enabled,
                    SUM(CASE WHEN sms_enabled = 1 THEN 1 ELSE 0 END) as sms_enabled,
                    SUM(CASE WHEN push_enabled = 1 THEN 1 ELSE 0 END) as push_enabled
                FROM {$instance->table} 
                WHERE school_id = ?
                GROUP BY notification_type";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get available notification types
     */
    public static function getNotificationTypes(): array
    {
        return [
            self::TYPE_HOMEWORK => 'Homework Assignments',
            self::TYPE_NOTICE => 'School Notices',
            self::TYPE_FEE => 'Fee Payments',
            self::TYPE_EXAM => 'Examinations',
            self::TYPE_ATTENDANCE => 'Attendance Updates'
        ];
    }

    /**
     * Validate notification preference data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'user_id' => 'required|integer|exists:users,id',
            'notification_type' => 'required|in:homework,notice,fee,exam,attendance',
            'email_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
            'push_enabled' => 'boolean',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Bulk update preferences for multiple users
     */
    public static function bulkUpdatePreferences(array $userIds, int $schoolId, string $type, array $settings): array
    {
        $results = ['success' => [], 'failed' => []];
        
        foreach ($userIds as $userId) {
            try {
                $preference = static::where('user_id', $userId)
                                   ->where('notification_type', $type)
                                   ->first();
                
                if ($preference) {
                    $preference->email_enabled = $settings['email'] ?? $preference->email_enabled;
                    $preference->sms_enabled = $settings['sms'] ?? $preference->sms_enabled;
                    $preference->push_enabled = $settings['push'] ?? $preference->push_enabled;
                    $preference->save();
                } else {
                    static::create([
                        'user_id' => $userId,
                        'notification_type' => $type,
                        'email_enabled' => $settings['email'] ?? true,
                        'sms_enabled' => $settings['sms'] ?? true,
                        'push_enabled' => $settings['push'] ?? true,
                        'school_id' => $schoolId
                    ]);
                }
                
                $results['success'][] = $userId;
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'user_id' => $userId,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Reset preferences to default for a user
     */
    public static function resetToDefault(int $userId, int $schoolId): void
    {
        // Delete existing preferences
        static::where('user_id', $userId)->delete();
        
        // Create default preferences
        static::createDefaultPreferences($userId, $schoolId);
    }

    /**
     * Get preference summary for dashboard
     */
    public static function getPreferenceSummary(int $userId): array
    {
        $preferences = static::getPreferencesForUser($userId);
        
        $summary = [
            'total_types' => count($preferences),
            'email_enabled' => 0,
            'sms_enabled' => 0,
            'push_enabled' => 0
        ];
        
        foreach ($preferences as $type => $settings) {
            if ($settings['email']) $summary['email_enabled']++;
            if ($settings['sms']) $summary['sms_enabled']++;
            if ($settings['push']) $summary['push_enabled']++;
        }
        
        return $summary;
    }
}