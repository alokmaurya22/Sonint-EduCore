<?php

/**
 * Create notification preferences and logs tables
 * Manages user notification preferences and delivery tracking
 */

return new class {
    
    public function up($db): void
    {
        // Create notification_preferences table
        $db->execute("
            CREATE TABLE notification_preferences (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                notification_type ENUM('homework', 'notice', 'fee', 'exam', 'attendance') NOT NULL,
                email_enabled BOOLEAN DEFAULT TRUE,
                sms_enabled BOOLEAN DEFAULT TRUE,
                push_enabled BOOLEAN DEFAULT TRUE,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_type (user_id, notification_type),
                INDEX idx_school_type (school_id, notification_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create notification_logs table for tracking delivery
        $db->execute("
            CREATE TABLE notification_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT,
                notification_type ENUM('homework', 'notice', 'fee', 'exam', 'attendance') NOT NULL,
                delivery_method ENUM('email', 'sms', 'push') NOT NULL,
                recipient VARCHAR(255) NOT NULL,
                subject VARCHAR(500),
                message TEXT,
                status ENUM('pending', 'sent', 'failed', 'delivered', 'bounced') DEFAULT 'pending',
                error_message TEXT,
                reference_id INT,
                reference_type VARCHAR(50),
                school_id INT NOT NULL,
                sent_at TIMESTAMP NULL,
                delivered_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_user_type (user_id, notification_type),
                INDEX idx_status (status),
                INDEX idx_reference (reference_type, reference_id),
                INDEX idx_sent_at (sent_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create notification_queue table for batch processing
        $db->execute("
            CREATE TABLE notification_queue (
                id INT PRIMARY KEY AUTO_INCREMENT,
                notification_type ENUM('homework', 'notice', 'fee', 'exam', 'attendance') NOT NULL,
                delivery_method ENUM('email', 'sms', 'push') NOT NULL,
                recipient VARCHAR(255) NOT NULL,
                subject VARCHAR(500),
                message TEXT NOT NULL,
                reference_id INT,
                reference_type VARCHAR(50),
                priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
                scheduled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                attempts INT DEFAULT 0,
                max_attempts INT DEFAULT 3,
                status ENUM('pending', 'processing', 'sent', 'failed') DEFAULT 'pending',
                error_message TEXT,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_status_priority (status, priority),
                INDEX idx_scheduled_at (scheduled_at),
                INDEX idx_reference (reference_type, reference_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Insert default notification preferences for existing users
        $db->execute("
            INSERT INTO notification_preferences (user_id, notification_type, email_enabled, sms_enabled, push_enabled, school_id)
            SELECT 
                u.id,
                nt.type,
                TRUE,
                TRUE,
                TRUE,
                u.school_id
            FROM users u
            CROSS JOIN (
                SELECT 'homework' as type
                UNION SELECT 'notice'
                UNION SELECT 'fee'
                UNION SELECT 'exam'
                UNION SELECT 'attendance'
            ) nt
            WHERE u.is_active = TRUE
        ");
    }

    public function down($db): void
    {
        // Drop tables in reverse order
        $db->execute("DROP TABLE IF EXISTS notification_queue");
        $db->execute("DROP TABLE IF EXISTS notification_logs");
        $db->execute("DROP TABLE IF EXISTS notification_preferences");
    }
};