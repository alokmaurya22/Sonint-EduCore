<?php

namespace App\Core;

use App\Models\School;

/**
 * School Configuration Manager
 * Handles school-specific configuration and settings
 */
class SchoolConfig
{
    private static $instance = null;
    private $schoolId = null;
    private $config = [];
    private $defaultConfig = [
        'timezone' => 'Asia/Kolkata',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i:s',
        'currency' => 'INR',
        'currency_symbol' => '₹',
        'academic_year_start' => '04-01', // April 1st
        'academic_year_end' => '03-31',   // March 31st
        'attendance_grace_minutes' => 15,
        'late_fee_percentage' => 2.0,
        'max_file_upload_size' => '10MB',
        'allowed_file_types' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
        'session_timeout' => 3600, // 1 hour
        'password_min_length' => 8,
        'max_login_attempts' => 5,
        'lockout_duration' => 900, // 15 minutes
        'backup_retention_days' => 30,
        'notification_channels' => ['email', 'sms'],
        'theme' => [
            'primary_color' => '#004aad',
            'secondary_color' => '#f8f9fa',
            'logo_path' => null,
            'favicon_path' => null
        ],
        'features' => [
            'attendance_tracking' => true,
            'fee_management' => true,
            'examination_module' => true,
            'library_management' => true,
            'homework_module' => true,
            'notice_board' => true,
            'parent_portal' => true,
            'student_portal' => true,
            'mobile_app' => false,
            'sms_notifications' => false,
            'email_notifications' => true,
            'online_payments' => false
        ]
    ];

    private function __construct() {}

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
     * Set school context
     */
    public function setSchool(int $schoolId): void
    {
        if ($this->schoolId !== $schoolId) {
            $this->schoolId = $schoolId;
            $this->loadConfig();
        }
    }

    /**
     * Get configuration value
     */
    public function get(string $key, $default = null)
    {
        return $this->getNestedValue($this->config, $key, $default);
    }

    /**
     * Set configuration value
     */
    public function set(string $key, $value): void
    {
        $this->setNestedValue($this->config, $key, $value);
        $this->saveConfig();
    }

    /**
     * Get all configuration
     */
    public function all(): array
    {
        return $this->config;
    }

    /**
     * Check if feature is enabled
     */
    public function isFeatureEnabled(string $feature): bool
    {
        return (bool) $this->get("features.{$feature}", false);
    }

    /**
     * Enable feature
     */
    public function enableFeature(string $feature): void
    {
        $this->set("features.{$feature}", true);
    }

    /**
     * Disable feature
     */
    public function disableFeature(string $feature): void
    {
        $this->set("features.{$feature}", false);
    }

    /**
     * Get theme configuration
     */
    public function getTheme(): array
    {
        return $this->get('theme', $this->defaultConfig['theme']);
    }

    /**
     * Update theme configuration
     */
    public function updateTheme(array $theme): void
    {
        $currentTheme = $this->getTheme();
        $newTheme = array_merge($currentTheme, $theme);
        $this->set('theme', $newTheme);
    }

    /**
     * Get academic year dates
     */
    public function getAcademicYear(): array
    {
        $currentYear = date('Y');
        $startMonth = explode('-', $this->get('academic_year_start', '04-01'));
        $endMonth = explode('-', $this->get('academic_year_end', '03-31'));
        
        $startDate = $currentYear . '-' . $startMonth[0] . '-' . $startMonth[1];
        $endDate = ($currentYear + 1) . '-' . $endMonth[0] . '-' . $endMonth[1];
        
        // Adjust if we're past the academic year start
        if (date('m-d') < $startMonth[0] . '-' . $startMonth[1]) {
            $startDate = ($currentYear - 1) . '-' . $startMonth[0] . '-' . $startMonth[1];
            $endDate = $currentYear . '-' . $endMonth[0] . '-' . $endMonth[1];
        }
        
        return [
            'start' => $startDate,
            'end' => $endDate,
            'year' => date('Y', strtotime($startDate)) . '-' . date('Y', strtotime($endDate))
        ];
    }

    /**
     * Format date according to school settings
     */
    public function formatDate(string $date): string
    {
        $format = $this->get('date_format', 'Y-m-d');
        return date($format, strtotime($date));
    }

    /**
     * Format time according to school settings
     */
    public function formatTime(string $time): string
    {
        $format = $this->get('time_format', 'H:i:s');
        return date($format, strtotime($time));
    }

    /**
     * Format currency amount
     */
    public function formatCurrency(float $amount): string
    {
        $symbol = $this->get('currency_symbol', '₹');
        return $symbol . number_format($amount, 2);
    }

    /**
     * Get timezone
     */
    public function getTimezone(): string
    {
        return $this->get('timezone', 'Asia/Kolkata');
    }

    /**
     * Reset to default configuration
     */
    public function resetToDefaults(): void
    {
        $this->config = $this->defaultConfig;
        $this->saveConfig();
    }

    /**
     * Load configuration from database
     */
    private function loadConfig(): void
    {
        if (!$this->schoolId) {
            $this->config = $this->defaultConfig;
            return;
        }

        try {
            $db = Database::getInstance();
            $result = $db->query(
                "SELECT config_data FROM school_configs WHERE school_id = ?",
                [$this->schoolId]
            );

            if ($result && !empty($result)) {
                $configData = json_decode($result[0]['config_data'], true);
                $this->config = array_merge($this->defaultConfig, $configData ?: []);
            } else {
                $this->config = $this->defaultConfig;
                $this->saveConfig(); // Create default config
            }
        } catch (\Exception $e) {
            // Fallback to default config if database error
            $this->config = $this->defaultConfig;
        }
    }

    /**
     * Save configuration to database
     */
    private function saveConfig(): void
    {
        if (!$this->schoolId) {
            return;
        }

        try {
            $db = Database::getInstance();
            
            // Create table if not exists
            $db->execute("
                CREATE TABLE IF NOT EXISTS school_configs (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    school_id INT NOT NULL,
                    config_data JSON NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_school (school_id),
                    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Save or update configuration
            $configJson = json_encode($this->config);
            $db->execute(
                "INSERT INTO school_configs (school_id, config_data) 
                 VALUES (?, ?) 
                 ON DUPLICATE KEY UPDATE config_data = VALUES(config_data)",
                [$this->schoolId, $configJson]
            );
        } catch (\Exception $e) {
            // Log error but don't throw to avoid breaking the application
            error_log("Failed to save school config: " . $e->getMessage());
        }
    }

    /**
     * Get nested array value using dot notation
     */
    private function getNestedValue(array $array, string $key, $default = null)
    {
        if (strpos($key, '.') === false) {
            return $array[$key] ?? $default;
        }

        $keys = explode('.', $key);
        $value = $array;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Set nested array value using dot notation
     */
    private function setNestedValue(array &$array, string $key, $value): void
    {
        if (strpos($key, '.') === false) {
            $array[$key] = $value;
            return;
        }

        $keys = explode('.', $key);
        $current = &$array;

        foreach ($keys as $k) {
            if (!isset($current[$k]) || !is_array($current[$k])) {
                $current[$k] = [];
            }
            $current = &$current[$k];
        }

        $current = $value;
    }

    /**
     * Get configuration for current school context
     */
    public static function current(): self
    {
        $instance = self::getInstance();
        
        // Try to get school from session context
        $schoolContext = SchoolContextMiddleware::getCurrentSchool();
        if ($schoolContext) {
            $instance->setSchool($schoolContext['id']);
        }
        
        return $instance;
    }
}