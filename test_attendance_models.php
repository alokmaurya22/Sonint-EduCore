<?php

/**
 * Test Attendance Models
 * Simple test to verify attendance functionality works
 */

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_PATH', APP_ROOT . '/app');

// Load environment variables if .env file exists
if (file_exists(APP_ROOT . '/.env')) {
    $lines = file(APP_ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Include autoloader
require_once APP_PATH . '/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Database;
use App\Models\Attendance;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\User;
use App\Models\School;
use App\Models\SchoolClass;

// Register autoloader
Autoloader::register();

try {
    echo "Testing Attendance Models...\n\n";
    
    // Create test database connection (SQLite for testing)
    $db = new Database([
        'driver' => 'sqlite',
        'database' => ':memory:'
    ]);
    
    echo "✓ Database connection established\n";
    
    // Create test schema
    createTestSchema($db);
    echo "✓ Test schema created\n";
    
    // Create test data
    $schoolId = $db->insert('schools', [
        'name' => 'Test School',
        'code' => 'TEST001',
        'email' => 'test@school.com'
    ]);
    
    $classId = $db->insert('classes', [
        'name' => 'Class 10A',
        'grade_level' => 10,
        'school_id' => $schoolId
    ]);
    
    $teacherId = $db->insert('users', [
        'username' => 'teacher1',
        'email' => 'teacher@test.com',
        'password_hash' => password_hash('password', PASSWORD_DEFAULT),
        'role' => 'teacher',
        'school_id' => $schoolId
    ]);
    
    $studentId = $db->insert('students', [
        'admission_number' => 'ADM001',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'date_of_birth' => '2010-01-01',
        'gender' => 'male',
        'class_id' => $classId,
        'guardian_name' => 'Jane Doe',
        'admission_date' => date('Y-m-d'),
        'school_id' => $schoolId
    ]);
    
    echo "✓ Test data created\n";
    
    // Test student attendance
    echo "\nTesting Student Attendance:\n";
    
    $attendance = Attendance::markAttendance($studentId, date('Y-m-d'), 'present', $teacherId);
    echo "✓ Student attendance marked: " . $attendance->status . "\n";
    
    $stats = Attendance::getAttendanceStats($studentId);
    echo "✓ Attendance stats: {$stats['present']} present out of {$stats['total_days']} days\n";
    
    $summary = Attendance::getAttendanceSummary($schoolId);
    echo "✓ School attendance summary: {$summary['present']}/{$summary['total_students']} students present\n";
    
    // Test staff attendance
    echo "\nTesting Staff Attendance:\n";
    
    $staffAttendance = StaffAttendance::markAttendance(
        $teacherId, 
        date('Y-m-d'), 
        'present', 
        $teacherId,
        '09:00:00',
        '17:00:00'
    );
    echo "✓ Staff attendance marked: " . $staffAttendance->status . "\n";
    
    $staffStats = StaffAttendance::getAttendanceStats($teacherId);
    echo "✓ Staff attendance stats: {$staffStats['present']} present out of {$staffStats['total_days']} days\n";
    
    // Test bulk attendance
    echo "\nTesting Bulk Attendance:\n";
    
    $bulkData = [
        [
            'student_id' => $studentId,
            'date' => date('Y-m-d', strtotime('+1 day')),
            'status' => 'absent',
            'remarks' => 'Sick'
        ]
    ];
    
    $results = Attendance::bulkMarkAttendance($bulkData, $teacherId);
    echo "✓ Bulk attendance marked: " . count($results) . " records processed\n";
    
    // Test daily register
    echo "\nTesting Daily Register:\n";
    
    $register = Attendance::getDailyRegister($classId, date('Y-m-d'));
    echo "✓ Daily register retrieved: " . count($register) . " students\n";
    
    foreach ($register as $record) {
        echo "  - {$record['student']->first_name} {$record['student']->last_name}: {$record['status']}\n";
    }
    
    echo "\n✅ All attendance model tests passed!\n";
    
} catch (Exception $e) {
    echo "\n❌ Test failed: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    exit(1);
}

function createTestSchema($db) {
    // Schools table
    $db->execute("
        CREATE TABLE schools (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(200) NOT NULL,
            code VARCHAR(20) UNIQUE NOT NULL,
            email VARCHAR(100),
            subscription_status VARCHAR(20) DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Users table
    $db->execute("
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL,
            school_id INTEGER NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (school_id) REFERENCES schools(id)
        )
    ");

    // Classes table
    $db->execute("
        CREATE TABLE classes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            grade_level INTEGER NOT NULL,
            school_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (school_id) REFERENCES schools(id)
        )
    ");

    // Students table
    $db->execute("
        CREATE TABLE students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            admission_number VARCHAR(50) UNIQUE NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            date_of_birth DATE NOT NULL,
            gender VARCHAR(10) NOT NULL,
            class_id INTEGER,
            guardian_name VARCHAR(200),
            admission_date DATE NOT NULL,
            status VARCHAR(20) DEFAULT 'active',
            school_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES classes(id),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        )
    ");

    // Attendance table
    $db->execute("
        CREATE TABLE attendance (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            attendance_type VARCHAR(20) DEFAULT 'student',
            student_id INTEGER,
            teacher_id INTEGER,
            attendance_date DATE NOT NULL,
            status VARCHAR(20) NOT NULL,
            remarks TEXT,
            marked_by INTEGER NOT NULL,
            school_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id),
            FOREIGN KEY (marked_by) REFERENCES users(id),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        )
    ");

    // Staff Attendance table
    $db->execute("
        CREATE TABLE staff_attendance (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            staff_id INTEGER NOT NULL,
            attendance_date DATE NOT NULL,
            status VARCHAR(20) NOT NULL,
            check_in_time TIME,
            check_out_time TIME,
            remarks TEXT,
            marked_by INTEGER NOT NULL,
            school_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (staff_id) REFERENCES users(id),
            FOREIGN KEY (marked_by) REFERENCES users(id),
            FOREIGN KEY (school_id) REFERENCES schools(id)
        )
    ");
}