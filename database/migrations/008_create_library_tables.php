<?php

/**
 * Migration: Create Library Tables
 * Creates tables for library management including books, book issues, and assets
 */

use App\Core\Database;

class CreateLibraryTables
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function up(): void
    {
        // Create books table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS books (
                id INT PRIMARY KEY AUTO_INCREMENT,
                isbn VARCHAR(20) UNIQUE,
                title VARCHAR(255) NOT NULL,
                author VARCHAR(255) NOT NULL,
                publisher VARCHAR(255),
                publication_year YEAR,
                category VARCHAR(100) NOT NULL,
                language VARCHAR(50) DEFAULT 'English',
                pages INT,
                edition VARCHAR(50),
                description TEXT,
                location VARCHAR(100),
                total_copies INT NOT NULL DEFAULT 1,
                available_copies INT NOT NULL DEFAULT 1,
                price DECIMAL(10,2),
                purchase_date DATE,
                condition_status ENUM('excellent', 'good', 'fair', 'poor', 'damaged') DEFAULT 'good',
                status ENUM('active', 'inactive', 'lost', 'damaged') DEFAULT 'active',
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_isbn (isbn),
                INDEX idx_title (title),
                INDEX idx_author (author),
                INDEX idx_category (category),
                INDEX idx_school_status (school_id, status),
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create book_issues table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS book_issues (
                id INT PRIMARY KEY AUTO_INCREMENT,
                book_id INT NOT NULL,
                student_id INT NOT NULL,
                issued_by INT NOT NULL,
                issue_date DATE NOT NULL,
                due_date DATE NOT NULL,
                return_date DATE NULL,
                returned_by INT NULL,
                fine_amount DECIMAL(8,2) DEFAULT 0.00,
                fine_paid BOOLEAN DEFAULT FALSE,
                condition_on_issue ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
                condition_on_return ENUM('excellent', 'good', 'fair', 'poor', 'damaged', 'lost') NULL,
                notes TEXT,
                status ENUM('issued', 'returned', 'overdue', 'lost', 'damaged') DEFAULT 'issued',
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_book_student (book_id, student_id),
                INDEX idx_issue_date (issue_date),
                INDEX idx_due_date (due_date),
                INDEX idx_status (status),
                INDEX idx_school_status (school_id, status),
                FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (issued_by) REFERENCES users(id),
                FOREIGN KEY (returned_by) REFERENCES users(id),
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create book_reservations table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS book_reservations (
                id INT PRIMARY KEY AUTO_INCREMENT,
                book_id INT NOT NULL,
                student_id INT NOT NULL,
                reservation_date DATE NOT NULL,
                expiry_date DATE NOT NULL,
                status ENUM('active', 'fulfilled', 'expired', 'cancelled') DEFAULT 'active',
                priority INT DEFAULT 1,
                notes TEXT,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_book_student (book_id, student_id),
                INDEX idx_reservation_date (reservation_date),
                INDEX idx_expiry_date (expiry_date),
                INDEX idx_status (status),
                INDEX idx_school_status (school_id, status),
                FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_active_reservation (book_id, student_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create assets table for inventory management
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS assets (
                id INT PRIMARY KEY AUTO_INCREMENT,
                asset_code VARCHAR(50) UNIQUE NOT NULL,
                name VARCHAR(255) NOT NULL,
                category ENUM('uniform', 'lab_equipment', 'sports', 'furniture', 'electronics', 'stationery', 'other') NOT NULL,
                subcategory VARCHAR(100),
                description TEXT,
                brand VARCHAR(100),
                model VARCHAR(100),
                serial_number VARCHAR(100),
                purchase_date DATE,
                purchase_price DECIMAL(10,2),
                vendor VARCHAR(255),
                warranty_expiry DATE,
                location VARCHAR(255),
                total_quantity INT NOT NULL DEFAULT 1,
                available_quantity INT NOT NULL DEFAULT 1,
                minimum_stock_level INT DEFAULT 0,
                unit VARCHAR(50) DEFAULT 'piece',
                condition_status ENUM('excellent', 'good', 'fair', 'poor', 'damaged') DEFAULT 'good',
                status ENUM('active', 'inactive', 'maintenance', 'disposed') DEFAULT 'active',
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_asset_code (asset_code),
                INDEX idx_name (name),
                INDEX idx_category (category),
                INDEX idx_school_category (school_id, category),
                INDEX idx_school_status (school_id, status),
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create asset_issues table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS asset_issues (
                id INT PRIMARY KEY AUTO_INCREMENT,
                asset_id INT NOT NULL,
                issued_to_type ENUM('student', 'teacher', 'staff') NOT NULL,
                issued_to_id INT NOT NULL,
                issued_by INT NOT NULL,
                quantity INT NOT NULL DEFAULT 1,
                issue_date DATE NOT NULL,
                expected_return_date DATE,
                return_date DATE NULL,
                returned_by INT NULL,
                condition_on_issue ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
                condition_on_return ENUM('excellent', 'good', 'fair', 'poor', 'damaged', 'lost') NULL,
                notes TEXT,
                status ENUM('issued', 'returned', 'overdue', 'lost', 'damaged') DEFAULT 'issued',
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_asset_issue (asset_id, issued_to_type, issued_to_id),
                INDEX idx_issue_date (issue_date),
                INDEX idx_return_date (return_date),
                INDEX idx_status (status),
                INDEX idx_school_status (school_id, status),
                FOREIGN KEY (asset_id) REFERENCES assets(id) ON DELETE CASCADE,
                FOREIGN KEY (issued_by) REFERENCES users(id),
                FOREIGN KEY (returned_by) REFERENCES users(id),
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Create library_settings table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS library_settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                school_id INT NOT NULL,
                max_books_per_student INT DEFAULT 3,
                default_issue_days INT DEFAULT 14,
                fine_per_day DECIMAL(5,2) DEFAULT 1.00,
                max_fine_amount DECIMAL(8,2) DEFAULT 100.00,
                allow_renewals BOOLEAN DEFAULT TRUE,
                max_renewals INT DEFAULT 2,
                renewal_days INT DEFAULT 7,
                reservation_expiry_days INT DEFAULT 3,
                overdue_reminder_days INT DEFAULT 3,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_school_settings (school_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        echo "Library tables created successfully.\n";
    }

    public function down(): void
    {
        $this->db->exec("DROP TABLE IF EXISTS library_settings");
        $this->db->exec("DROP TABLE IF EXISTS asset_issues");
        $this->db->exec("DROP TABLE IF EXISTS assets");
        $this->db->exec("DROP TABLE IF EXISTS book_reservations");
        $this->db->exec("DROP TABLE IF EXISTS book_issues");
        $this->db->exec("DROP TABLE IF EXISTS books");
        
        echo "Library tables dropped successfully.\n";
    }
}