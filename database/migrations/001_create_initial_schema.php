<?php

/**
 * Initial Database Schema Migration
 * Creates all core tables for the Smart School ERP system
 */

return new class {
    
    public function up($db): void
    {
        // Create schools table
        $db->execute("
            CREATE TABLE schools (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(200) NOT NULL,
                code VARCHAR(20) UNIQUE NOT NULL,
                address TEXT,
                phone VARCHAR(20),
                email VARCHAR(100),
                subscription_status ENUM('active', 'suspended', 'expired') DEFAULT 'active',
                setup_fee_paid BOOLEAN DEFAULT FALSE,
                monthly_fee DECIMAL(10,2) DEFAULT 500.00,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_code (code),
                INDEX idx_subscription_status (subscription_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create users table
        $db->execute("
            CREATE TABLE users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('admin', 'teacher', 'parent', 'student') NOT NULL,
                school_id INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                last_login TIMESTAMP NULL,
                failed_login_attempts INT DEFAULT 0,
                locked_until TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_role (school_id, role),
                INDEX idx_email (email),
                INDEX idx_username (username)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create classes table
        $db->execute("
            CREATE TABLE classes (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                grade_level INT NOT NULL,
                school_id INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_grade (school_id, grade_level),
                UNIQUE KEY unique_school_class (school_id, name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create sections table
        $db->execute("
            CREATE TABLE sections (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(50) NOT NULL,
                class_id INT NOT NULL,
                capacity INT DEFAULT 40,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_class (class_id),
                UNIQUE KEY unique_class_section (class_id, name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create students table
        $db->execute("
            CREATE TABLE students (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT UNIQUE,
                admission_number VARCHAR(50) UNIQUE NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                last_name VARCHAR(100) NOT NULL,
                date_of_birth DATE NOT NULL,
                gender ENUM('male', 'female', 'other') NOT NULL,
                class_id INT,
                section_id INT,
                roll_number INT,
                photo_path VARCHAR(255),
                guardian_name VARCHAR(200),
                guardian_phone VARCHAR(20),
                guardian_email VARCHAR(100),
                address TEXT,
                admission_date DATE NOT NULL,
                status ENUM('active', 'transferred', 'graduated', 'dropped') DEFAULT 'active',
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
                FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_class (school_id, class_id),
                INDEX idx_admission_number (admission_number),
                INDEX idx_status (status),
                UNIQUE KEY unique_class_roll (class_id, section_id, roll_number)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create attendance table
        $db->execute("
            CREATE TABLE attendance (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT,
                teacher_id INT,
                attendance_date DATE NOT NULL,
                status ENUM('present', 'absent', 'leave', 'late') NOT NULL,
                remarks TEXT,
                marked_by INT NOT NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE RESTRICT,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_student_date (student_id, attendance_date),
                INDEX idx_school_date (school_id, attendance_date),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create fees table
        $db->execute("
            CREATE TABLE fees (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT NOT NULL,
                fee_type ENUM('tuition', 'exam', 'transport', 'library', 'other') NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                due_date DATE NOT NULL,
                status ENUM('pending', 'paid', 'overdue', 'waived') DEFAULT 'pending',
                description TEXT,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_status (school_id, status),
                INDEX idx_due_date (due_date),
                INDEX idx_student_type (student_id, fee_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create transactions table
        $db->execute("
            CREATE TABLE transactions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                fee_id INT NOT NULL,
                transaction_id VARCHAR(100) UNIQUE NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                payment_method ENUM('cash', 'upi', 'gpay', 'paytm', 'bank_transfer') NOT NULL,
                payment_status ENUM('pending', 'success', 'failed', 'refunded') NOT NULL,
                gateway_response JSON,
                receipt_path VARCHAR(255),
                processed_at TIMESTAMP NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_transaction_id (transaction_id),
                INDEX idx_school_status (school_id, payment_status),
                INDEX idx_payment_method (payment_method)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create exams table
        $db->execute("
            CREATE TABLE exams (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(200) NOT NULL,
                exam_type ENUM('unit_test', 'mid_term', 'final', 'annual') NOT NULL,
                class_id INT NOT NULL,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                max_marks INT DEFAULT 100,
                passing_marks INT DEFAULT 35,
                school_id INT NOT NULL,
                is_published BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_class (school_id, class_id),
                INDEX idx_exam_dates (start_date, end_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create subjects table
        $db->execute("
            CREATE TABLE subjects (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                code VARCHAR(20) NOT NULL,
                class_id INT NOT NULL,
                teacher_id INT,
                school_id INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_class (school_id, class_id),
                UNIQUE KEY unique_class_subject (class_id, code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create exam_results table
        $db->execute("
            CREATE TABLE exam_results (
                id INT PRIMARY KEY AUTO_INCREMENT,
                exam_id INT NOT NULL,
                student_id INT NOT NULL,
                subject_id INT NOT NULL,
                marks_obtained DECIMAL(5,2) NOT NULL,
                max_marks DECIMAL(5,2) NOT NULL,
                grade VARCHAR(5),
                remarks TEXT,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_exam_student_subject (exam_id, student_id, subject_id),
                INDEX idx_school_exam (school_id, exam_id),
                INDEX idx_student_exam (student_id, exam_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create homework table
        $db->execute("
            CREATE TABLE homework (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(200) NOT NULL,
                description TEXT,
                class_id INT NOT NULL,
                subject_id INT NOT NULL,
                teacher_id INT NOT NULL,
                due_date DATE NOT NULL,
                attachment_path VARCHAR(255),
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
                FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_class (school_id, class_id),
                INDEX idx_due_date (due_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create notices table
        $db->execute("
            CREATE TABLE notices (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(200) NOT NULL,
                content TEXT NOT NULL,
                category ENUM('general', 'academic', 'event', 'holiday', 'urgent') DEFAULT 'general',
                target_audience ENUM('all', 'students', 'parents', 'teachers') DEFAULT 'all',
                class_id INT NULL,
                is_published BOOLEAN DEFAULT FALSE,
                published_at TIMESTAMP NULL,
                created_by INT NOT NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_published (school_id, is_published),
                INDEX idx_category (category),
                INDEX idx_published_at (published_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create books table
        $db->execute("
            CREATE TABLE books (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(200) NOT NULL,
                author VARCHAR(200),
                isbn VARCHAR(20) UNIQUE,
                category VARCHAR(100),
                total_copies INT DEFAULT 1,
                available_copies INT DEFAULT 1,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_category (school_id, category),
                INDEX idx_isbn (isbn),
                INDEX idx_title (title)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create book_issues table
        $db->execute("
            CREATE TABLE book_issues (
                id INT PRIMARY KEY AUTO_INCREMENT,
                book_id INT NOT NULL,
                student_id INT NOT NULL,
                issued_date DATE NOT NULL,
                due_date DATE NOT NULL,
                returned_date DATE NULL,
                fine_amount DECIMAL(8,2) DEFAULT 0.00,
                status ENUM('issued', 'returned', 'overdue') DEFAULT 'issued',
                issued_by INT NOT NULL,
                returned_by INT NULL,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE RESTRICT,
                FOREIGN KEY (returned_by) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_status (school_id, status),
                INDEX idx_student_book (student_id, book_id),
                INDEX idx_due_date (due_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create assets table (for inventory management)
        $db->execute("
            CREATE TABLE assets (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(200) NOT NULL,
                category ENUM('uniform', 'lab_equipment', 'furniture', 'electronics', 'sports', 'other') NOT NULL,
                quantity INT DEFAULT 0,
                unit_price DECIMAL(10,2),
                total_value DECIMAL(12,2),
                condition_status ENUM('new', 'good', 'fair', 'poor', 'damaged') DEFAULT 'new',
                location VARCHAR(100),
                purchase_date DATE,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_school_category (school_id, category),
                INDEX idx_condition (condition_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create audit_logs table for tracking user actions
        $db->execute("
            CREATE TABLE audit_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT,
                action VARCHAR(100) NOT NULL,
                table_name VARCHAR(100),
                record_id INT,
                old_values JSON,
                new_values JSON,
                ip_address VARCHAR(45),
                user_agent TEXT,
                school_id INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                INDEX idx_user_action (user_id, action),
                INDEX idx_table_record (table_name, record_id),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down($db): void
    {
        // Drop tables in reverse order to handle foreign key constraints
        $tables = [
            'audit_logs',
            'assets',
            'book_issues',
            'books',
            'notices',
            'homework',
            'exam_results',
            'subjects',
            'exams',
            'transactions',
            'fees',
            'attendance',
            'students',
            'sections',
            'classes',
            'users',
            'schools'
        ];

        foreach ($tables as $table) {
            $db->execute("DROP TABLE IF EXISTS {$table}");
        }
    }
};