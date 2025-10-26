<?php

/**
 * Add notice tags support
 * Creates notice_tags table for better categorization and tagging
 */

return new class {
    
    public function up($db): void
    {
        // Create notice_tags table for many-to-many relationship
        $db->execute("
            CREATE TABLE notice_tags (
                id INT PRIMARY KEY AUTO_INCREMENT,
                notice_id INT NOT NULL,
                tag_name VARCHAR(50) NOT NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (notice_id) REFERENCES notices(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_notice_tag (notice_id, tag_name),
                INDEX idx_school_tag (school_id, tag_name),
                UNIQUE KEY unique_notice_tag (notice_id, tag_name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Add priority field to notices table for better sorting
        $db->execute("
            ALTER TABLE notices 
            ADD COLUMN priority ENUM('low', 'normal', 'high') DEFAULT 'normal' AFTER category,
            ADD COLUMN expires_at TIMESTAMP NULL AFTER published_at,
            ADD INDEX idx_priority (priority),
            ADD INDEX idx_expires_at (expires_at)
        ");

        // Add attachment support to notices
        $db->execute("
            ALTER TABLE notices 
            ADD COLUMN attachment_path VARCHAR(255) NULL AFTER content,
            ADD COLUMN attachment_name VARCHAR(255) NULL AFTER attachment_path
        ");
    }

    public function down($db): void
    {
        // Remove added columns from notices table
        $db->execute("
            ALTER TABLE notices 
            DROP COLUMN priority,
            DROP COLUMN expires_at,
            DROP COLUMN attachment_path,
            DROP COLUMN attachment_name
        ");

        // Drop notice_tags table
        $db->execute("DROP TABLE IF EXISTS notice_tags");
    }
};