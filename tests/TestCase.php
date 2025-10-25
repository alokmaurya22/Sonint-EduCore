<?php

namespace Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use App\Core\Database;
use App\Core\Migration;

/**
 * Base Test Case
 * Provides common testing functionality
 */
abstract class TestCase extends BaseTestCase
{
    protected $db;
    protected static $migrationRun = false;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Set up test database connection
        $this->db = new Database([
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'database' => $_ENV['DB_DATABASE'] ?? 'educore_test',
            'username' => $_ENV['DB_USERNAME'] ?? 'root',
            'password' => $_ENV['DB_PASSWORD'] ?? '',
            'charset' => 'utf8mb4'
        ]);
        
        // Run migrations once per test session
        if (!self::$migrationRun) {
            $this->runMigrations();
            self::$migrationRun = true;
        }
        
        // Start transaction for test isolation
        $this->db->beginTransaction();
    }

    protected function tearDown(): void
    {
        // Rollback transaction to clean up test data
        if ($this->db->inTransaction()) {
            $this->db->rollback();
        }
        
        parent::tearDown();
    }

    /**
     * Run database migrations for testing
     */
    protected function runMigrations(): void
    {
        // Create a simplified schema for SQLite testing
        $this->createTestSchema();
    }

    /**
     * Create test database schema
     */
    protected function createTestSchema(): void
    {
        // Drop tables if they exist (for clean testing)
        $tables = ['staff_attendance', 'attendance', 'students', 'classes', 'users', 'schools'];
        foreach ($tables as $table) {
            $this->db->execute("DROP TABLE IF EXISTS {$table}");
        }

        // Schools table
        $this->db->execute("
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
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Users table
        $this->db->execute("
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
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Classes table
        $this->db->execute("
            CREATE TABLE classes (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                grade_level INT NOT NULL,
                school_id INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Students table
        $this->db->execute("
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
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Attendance table
        $this->db->execute("
            CREATE TABLE attendance (
                id INT PRIMARY KEY AUTO_INCREMENT,
                attendance_type ENUM('student', 'staff') DEFAULT 'student',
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
                FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE RESTRICT,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Staff Attendance table
        $this->db->execute("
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
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    /**
     * Create test school
     */
    protected function createTestSchool(array $attributes = []): array
    {
        $defaultAttributes = [
            'name' => 'Test School',
            'code' => 'TEST' . rand(1000, 9999),
            'email' => 'test@school.com',
            'phone' => '1234567890',
            'subscription_status' => 'active'
        ];

        $attributes = array_merge($defaultAttributes, $attributes);
        $id = $this->db->insert('schools', $attributes);
        
        return array_merge($attributes, ['id' => $id]);
    }

    /**
     * Create test user
     */
    protected function createTestUser(array $attributes = []): array
    {
        if (!isset($attributes['school_id'])) {
            $school = $this->createTestSchool();
            $attributes['school_id'] = $school['id'];
        }

        $defaultAttributes = [
            'username' => 'testuser' . rand(1000, 9999),
            'email' => 'test' . rand(1000, 9999) . '@example.com',
            'password_hash' => password_hash('password', PASSWORD_DEFAULT),
            'role' => 'student'
        ];

        $attributes = array_merge($defaultAttributes, $attributes);
        $id = $this->db->insert('users', $attributes);
        
        return array_merge($attributes, ['id' => $id]);
    }

    /**
     * Create test student
     */
    protected function createTestStudent(array $attributes = []): array
    {
        if (!isset($attributes['school_id'])) {
            $school = $this->createTestSchool();
            $attributes['school_id'] = $school['id'];
        }

        $defaultAttributes = [
            'admission_number' => 'ADM' . rand(10000, 99999),
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '9876543210',
            'admission_date' => date('Y-m-d')
        ];

        $attributes = array_merge($defaultAttributes, $attributes);
        $id = $this->db->insert('students', $attributes);
        
        return array_merge($attributes, ['id' => $id]);
    }
}