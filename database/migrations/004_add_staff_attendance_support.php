<?php

use App\Core\Migration;
use App\Core\Database;

/**
 * Migration to add staff attendance support
 */
class AddStaffAttendanceSupport extends Migration
{
    public function up(): void
    {
        $db = Database::getInstance();
        
        // Create staff_attendance table for tracking staff attendance
        $db->execute("
            CREATE TABLE staff_attendance (
                id INT PRIMARY KEY AUTO_INCREMENT,
                staff_id INT NOT NULL,
                attendance_date DATE NOT NULL,
                status ENUM('present', 'absent', 'leave', 'late', 'half_day') NOT NULL,
                check_in_time TIME,
                check_out_time TIME,
                remarks TEXT,
                marked_by INT NOT NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE RESTRICT,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_staff_date (staff_id, attendance_date),
                INDEX idx_school_date (school_id, attendance_date),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Add attendance_type column to existing attendance table to distinguish between student and staff
        $db->execute("
            ALTER TABLE attendance 
            ADD COLUMN attendance_type ENUM('student', 'staff') DEFAULT 'student' AFTER id
        ");
        
        // Add index for attendance_type
        $db->execute("
            ALTER TABLE attendance 
            ADD INDEX idx_type_date (attendance_type, attendance_date)
        ");
    }

    public function down(): void
    {
        $db = Database::getInstance();
        
        // Drop staff_attendance table
        $db->execute("DROP TABLE IF EXISTS staff_attendance");
        
        // Remove attendance_type column from attendance table
        $db->execute("ALTER TABLE attendance DROP COLUMN attendance_type");
        $db->execute("ALTER TABLE attendance DROP INDEX idx_type_date");
    }
}