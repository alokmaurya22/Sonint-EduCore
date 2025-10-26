<?php

/**
 * Fee Types Table Migration
 * Creates fee_types table for managing different fee categories
 */

return new class {
    
    public function up($db): void
    {
        // Create fee_types table
        $db->execute("
            CREATE TABLE fee_types (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                code VARCHAR(20) NOT NULL,
                description TEXT,
                default_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                penalty_rate DECIMAL(5,2) DEFAULT 1.00,
                is_recurring BOOLEAN DEFAULT FALSE,
                recurrence_period ENUM('monthly', 'quarterly', 'annually') DEFAULT 'monthly',
                is_active BOOLEAN DEFAULT TRUE,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_school_code (school_id, code),
                INDEX idx_school_active (school_id, is_active),
                INDEX idx_recurring (is_recurring)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Insert default fee types for existing schools
        $db->execute("
            INSERT INTO fee_types (name, code, description, default_amount, penalty_rate, school_id)
            SELECT 
                'Tuition Fee' as name,
                'tuition' as code,
                'Monthly tuition fee for academic instruction' as description,
                1000.00 as default_amount,
                2.00 as penalty_rate,
                id as school_id
            FROM schools
        ");

        $db->execute("
            INSERT INTO fee_types (name, code, description, default_amount, penalty_rate, school_id)
            SELECT 
                'Examination Fee' as name,
                'exam' as code,
                'Fee for conducting examinations and assessments' as description,
                200.00 as default_amount,
                1.50 as penalty_rate,
                id as school_id
            FROM schools
        ");

        $db->execute("
            INSERT INTO fee_types (name, code, description, default_amount, penalty_rate, school_id)
            SELECT 
                'Transport Fee' as name,
                'transport' as code,
                'Monthly transportation service fee' as description,
                500.00 as default_amount,
                1.00 as penalty_rate,
                id as school_id
            FROM schools
        ");

        $db->execute("
            INSERT INTO fee_types (name, code, description, default_amount, penalty_rate, school_id)
            SELECT 
                'Library Fee' as name,
                'library' as code,
                'Annual library maintenance and book access fee' as description,
                100.00 as default_amount,
                0.50 as penalty_rate,
                id as school_id
            FROM schools
        ");
    }

    public function down($db): void
    {
        $db->execute("DROP TABLE IF EXISTS fee_types");
    }
};