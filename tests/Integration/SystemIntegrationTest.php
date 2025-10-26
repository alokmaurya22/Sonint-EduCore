<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Core\Database;
use App\Core\Logger;
use App\Core\AuditTrail;
use App\Core\PerformanceMonitor;
use App\Core\ErrorTracker;

/**
 * System Integration Tests
 * Tests complete user workflows across modules and multi-school data isolation
 */
class SystemIntegrationTest extends TestCase
{
    private $school1;
    private $school2;
    private $admin1;
    private $admin2;
    private $teacher1;
    private $teacher2;
    private $students1 = [];
    private $students2 = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->setupTestData();
    }
    
    /**
     * Setup test data for multi-school testing
     */
    private function setupTestData(): void
    {
        // Create two schools
        $this->school1 = $this->createTestSchool([
            'name' => 'School One',
            'code' => 'SCH001'
        ]);
        
        $this->school2 = $this->createTestSchool([
            'name' => 'School Two', 
            'code' => 'SCH002'
        ]);
        
        // Create admin users for each school
        $this->admin1 = $this->createTestUser([
            'username' => 'admin1',
            'email' => 'admin1@school1.com',
            'role' => 'admin',
            'school_id' => $this->school1['id']
        ]);
        
        $this->admin2 = $this->createTestUser([
            'username' => 'admin2',
            'email' => 'admin2@school2.com',
            'role' => 'admin',
            'school_id' => $this->school2['id']
        ]);
        
        // Create teacher users
        $this->teacher1 = $this->createTestUser([
            'username' => 'teacher1',
            'email' => 'teacher1@school1.com',
            'role' => 'teacher',
            'school_id' => $this->school1['id']
        ]);
        
        $this->teacher2 = $this->createTestUser([
            'username' => 'teacher2',
            'email' => 'teacher2@school2.com',
            'role' => 'teacher',
            'school_id' => $this->school2['id']
        ]);
        
        // Create classes for each school
        $class1 = $this->db->insert('classes', [
            'name' => 'Grade 9A',
            'grade_level' => 9,
            'school_id' => $this->school1['id']
        ]);
        
        $class2 = $this->db->insert('classes', [
            'name' => 'Grade 9B',
            'grade_level' => 9,
            'school_id' => $this->school2['id']
        ]);
        
        // Create students for each school
        for ($i = 1; $i <= 3; $i++) {
            $this->students1[] = $this->createTestStudent([
                'admission_number' => 'SCH001-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'first_name' => 'Student' . $i,
                'last_name' => 'School1',
                'class_id' => $class1,
                'school_id' => $this->school1['id']
            ]);
            
            $this->students2[] = $this->createTestStudent([
                'admission_number' => 'SCH002-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'first_name' => 'Student' . $i,
                'last_name' => 'School2',
                'class_id' => $class2,
                'school_id' => $this->school2['id']
            ]);
        }
    }
    
    /**
     * Test complete student enrollment workflow
     */
    public function testStudentEnrollmentWorkflow(): void
    {
        // Test student creation
        $newStudent = [
            'admission_number' => 'SCH001-004',
            'first_name' => 'New',
            'last_name' => 'Student',
            'date_of_birth' => '2010-05-15',
            'gender' => 'female',
            'guardian_name' => 'Guardian Name',
            'guardian_phone' => '1234567890',
            'guardian_email' => 'guardian@example.com',
            'admission_date' => date('Y-m-d'),
            'school_id' => $this->school1['id']
        ];
        
        $studentId = $this->db->insert('students', $newStudent);
        $this->assertGreaterThan(0, $studentId);
        
        // Verify student was created in correct school
        $student = $this->db->query("SELECT * FROM students WHERE id = ?", [$studentId])->fetch();
        $this->assertEquals($this->school1['id'], $student['school_id']);
        $this->assertEquals('New', $student['first_name']);
        
        // Test student update
        $this->db->update('students', ['guardian_phone' => '9876543210'], ['id' => $studentId]);
        
        $updatedStudent = $this->db->query("SELECT * FROM students WHERE id = ?", [$studentId])->fetch();
        $this->assertEquals('9876543210', $updatedStudent['guardian_phone']);
        
        // Test student search within school
        $searchResults = $this->db->query(
            "SELECT * FROM students WHERE school_id = ? AND first_name LIKE ?",
            [$this->school1['id'], '%New%']
        )->fetchAll();
        
        $this->assertCount(1, $searchResults);
        $this->assertEquals($studentId, $searchResults[0]['id']);
    }
    
    /**
     * Test attendance workflow across multiple students
     */
    public function testAttendanceWorkflow(): void
    {
        $attendanceDate = date('Y-m-d');
        
        // Mark attendance for school 1 students
        foreach ($this->students1 as $student) {
            $attendanceId = $this->db->insert('attendance', [
                'student_id' => $student['id'],
                'attendance_date' => $attendanceDate,
                'status' => 'present',
                'marked_by' => $this->teacher1['id'],
                'school_id' => $this->school1['id']
            ]);
            
            $this->assertGreaterThan(0, $attendanceId);
        }
        
        // Mark attendance for school 2 students
        foreach ($this->students2 as $student) {
            $attendanceId = $this->db->insert('attendance', [
                'student_id' => $student['id'],
                'attendance_date' => $attendanceDate,
                'status' => 'absent',
                'marked_by' => $this->teacher2['id'],
                'school_id' => $this->school2['id']
            ]);
            
            $this->assertGreaterThan(0, $attendanceId);
        }
        
        // Test attendance report for school 1
        $school1Attendance = $this->db->query(
            "SELECT COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present 
             FROM attendance 
             WHERE school_id = ? AND attendance_date = ?",
            [$this->school1['id'], $attendanceDate]
        )->fetch();
        
        $this->assertEquals(3, $school1Attendance['total']);
        $this->assertEquals(3, $school1Attendance['present']);
        
        // Test attendance report for school 2
        $school2Attendance = $this->db->query(
            "SELECT COUNT(*) as total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present 
             FROM attendance 
             WHERE school_id = ? AND attendance_date = ?",
            [$this->school2['id'], $attendanceDate]
        )->fetch();
        
        $this->assertEquals(3, $school2Attendance['total']);
        $this->assertEquals(0, $school2Attendance['present']);
    } 
   
    /**
     * Test multi-school data isolation
     */
    public function testMultiSchoolDataIsolation(): void
    {
        // Verify school 1 admin can only see school 1 data
        $school1Students = $this->db->query(
            "SELECT * FROM students WHERE school_id = ?",
            [$this->school1['id']]
        )->fetchAll();
        
        $this->assertCount(3, $school1Students);
        foreach ($school1Students as $student) {
            $this->assertEquals($this->school1['id'], $student['school_id']);
            $this->assertStringContains('School1', $student['last_name']);
        }
        
        // Verify school 2 admin can only see school 2 data
        $school2Students = $this->db->query(
            "SELECT * FROM students WHERE school_id = ?",
            [$this->school2['id']]
        )->fetchAll();
        
        $this->assertCount(3, $school2Students);
        foreach ($school2Students as $student) {
            $this->assertEquals($this->school2['id'], $student['school_id']);
            $this->assertStringContains('School2', $student['last_name']);
        }
        
        // Verify cross-school data access is prevented
        $crossSchoolQuery = $this->db->query(
            "SELECT COUNT(*) as count FROM students WHERE school_id != ?",
            [$this->school1['id']]
        )->fetch();
        
        $this->assertEquals(3, $crossSchoolQuery['count']); // Should only see other school's data
        
        // Test user isolation
        $school1Users = $this->db->query(
            "SELECT * FROM users WHERE school_id = ?",
            [$this->school1['id']]
        )->fetchAll();
        
        $this->assertCount(2, $school1Users); // admin1 and teacher1
        
        $school2Users = $this->db->query(
            "SELECT * FROM users WHERE school_id = ?",
            [$this->school2['id']]
        )->fetchAll();
        
        $this->assertCount(2, $school2Users); // admin2 and teacher2
    }
    
    /**
     * Test complete fee management workflow
     */
    public function testFeeManagementWorkflow(): void
    {
        // Create fees table for testing
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS fees (
                id INT PRIMARY KEY AUTO_INCREMENT,
                student_id INT NOT NULL,
                fee_type ENUM('tuition', 'exam', 'transport', 'library', 'other') NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                due_date DATE NOT NULL,
                status ENUM('pending', 'paid', 'overdue', 'waived') DEFAULT 'pending',
                description TEXT,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            )
        ");
        
        // Create transactions table for testing
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS transactions (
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
                FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            )
        ");
        
        // Create fees for students
        $feeTypes = ['tuition', 'exam', 'transport'];
        $amounts = [1000.00, 200.00, 300.00];
        
        foreach ($this->students1 as $student) {
            foreach ($feeTypes as $index => $feeType) {
                $feeId = $this->db->insert('fees', [
                    'student_id' => $student['id'],
                    'fee_type' => $feeType,
                    'amount' => $amounts[$index],
                    'due_date' => date('Y-m-d', strtotime('+30 days')),
                    'status' => 'pending',
                    'school_id' => $this->school1['id']
                ]);
                
                $this->assertGreaterThan(0, $feeId);
            }
        }
        
        // Test fee payment
        $fee = $this->db->query(
            "SELECT * FROM fees WHERE school_id = ? LIMIT 1",
            [$this->school1['id']]
        )->fetch();
        
        $transactionId = $this->db->insert('transactions', [
            'fee_id' => $fee['id'],
            'transaction_id' => 'TXN' . time(),
            'amount' => $fee['amount'],
            'payment_method' => 'upi',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school1['id']
        ]);
        
        $this->assertGreaterThan(0, $transactionId);
        
        // Update fee status
        $this->db->update('fees', ['status' => 'paid'], ['id' => $fee['id']]);
        
        // Verify payment
        $paidFee = $this->db->query("SELECT * FROM fees WHERE id = ?", [$fee['id']])->fetch();
        $this->assertEquals('paid', $paidFee['status']);
        
        // Test fee reports
        $feeReport = $this->db->query(
            "SELECT 
                COUNT(*) as total_fees,
                SUM(amount) as total_amount,
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as paid_amount,
                SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as pending_amount
             FROM fees 
             WHERE school_id = ?",
            [$this->school1['id']]
        )->fetch();
        
        $this->assertEquals(9, $feeReport['total_fees']); // 3 students × 3 fee types
        $this->assertEquals(4500.00, $feeReport['total_amount']); // 3 × (1000 + 200 + 300)
        $this->assertGreaterThan(0, $feeReport['paid_amount']);
    }
    
    /**
     * Test user authentication and authorization workflow
     */
    public function testAuthenticationAuthorizationWorkflow(): void
    {
        // Test password verification
        $this->assertTrue(password_verify('password', $this->admin1['password_hash']));
        $this->assertTrue(password_verify('password', $this->teacher1['password_hash']));
        
        // Test role-based access
        $this->assertEquals('admin', $this->admin1['role']);
        $this->assertEquals('teacher', $this->teacher1['role']);
        
        // Test school-based access
        $this->assertEquals($this->school1['id'], $this->admin1['school_id']);
        $this->assertEquals($this->school1['id'], $this->teacher1['school_id']);
        
        // Test user status
        $this->assertTrue((bool)$this->admin1['is_active']);
        $this->assertTrue((bool)$this->teacher1['is_active']);
        
        // Test failed login attempts (simulate)
        $this->db->update('users', ['failed_login_attempts' => 3], ['id' => $this->teacher1['id']]);
        
        $lockedUser = $this->db->query("SELECT * FROM users WHERE id = ?", [$this->teacher1['id']])->fetch();
        $this->assertEquals(3, $lockedUser['failed_login_attempts']);
        
        // Test account unlock
        $this->db->update('users', [
            'failed_login_attempts' => 0,
            'locked_until' => null
        ], ['id' => $this->teacher1['id']]);
        
        $unlockedUser = $this->db->query("SELECT * FROM users WHERE id = ?", [$this->teacher1['id']])->fetch();
        $this->assertEquals(0, $unlockedUser['failed_login_attempts']);
    }
    
    /**
     * Test system logging and monitoring integration
     */
    public function testLoggingAndMonitoringIntegration(): void
    {
        // Test audit trail logging
        AuditTrail::log(
            $this->admin1['id'],
            'TEST_ACTION',
            'students',
            $this->students1[0]['id'],
            null,
            ['test' => 'data'],
            $this->school1['id']
        );
        
        // Verify audit log was created
        $auditLogs = $this->db->query(
            "SELECT * FROM audit_logs WHERE user_id = ? AND action = 'TEST_ACTION'",
            [$this->admin1['id']]
        )->fetchAll();
        
        $this->assertCount(1, $auditLogs);
        $this->assertEquals($this->school1['id'], $auditLogs[0]['school_id']);
        
        // Test performance monitoring
        PerformanceMonitor::startRequest();
        PerformanceMonitor::checkpoint('test_checkpoint');
        
        // Simulate some work
        usleep(10000); // 10ms
        
        PerformanceMonitor::trackQuery('SELECT * FROM students', [], 5.5);
        PerformanceMonitor::endRequest();
        
        // Test error tracking
        ErrorTracker::trackError('Test error message', ['context' => 'test'], 'ERROR');
        
        // Verify error was tracked
        $errorStats = ErrorTracker::getStatistics(1);
        $this->assertArrayHasKey('overview', $errorStats);
    }
    
    /**
     * Test data export and import workflows
     */
    public function testDataExportImportWorkflow(): void
    {
        // Test student data export
        $students = $this->db->query(
            "SELECT admission_number, first_name, last_name, guardian_name, guardian_phone 
             FROM students 
             WHERE school_id = ?",
            [$this->school1['id']]
        )->fetchAll();
        
        $this->assertCount(3, $students);
        
        // Test CSV format export
        $csvData = [];
        $csvData[] = ['Admission Number', 'First Name', 'Last Name', 'Guardian Name', 'Guardian Phone'];
        
        foreach ($students as $student) {
            $csvData[] = [
                $student['admission_number'],
                $student['first_name'],
                $student['last_name'],
                $student['guardian_name'],
                $student['guardian_phone']
            ];
        }
        
        $this->assertCount(4, $csvData); // Header + 3 students
        $this->assertEquals('Admission Number', $csvData[0][0]);
        $this->assertEquals('SCH001-001', $csvData[1][0]);
        
        // Test attendance export
        $attendanceDate = date('Y-m-d');
        
        // Create attendance data
        foreach ($this->students1 as $student) {
            $this->db->insert('attendance', [
                'student_id' => $student['id'],
                'attendance_date' => $attendanceDate,
                'status' => 'present',
                'marked_by' => $this->teacher1['id'],
                'school_id' => $this->school1['id']
            ]);
        }
        
        $attendanceData = $this->db->query(
            "SELECT s.admission_number, s.first_name, s.last_name, a.status, a.attendance_date
             FROM attendance a
             JOIN students s ON a.student_id = s.id
             WHERE a.school_id = ? AND a.attendance_date = ?",
            [$this->school1['id'], $attendanceDate]
        )->fetchAll();
        
        $this->assertCount(3, $attendanceData);
        foreach ($attendanceData as $record) {
            $this->assertEquals('present', $record['status']);
            $this->assertEquals($attendanceDate, $record['attendance_date']);
        }
    } 
   
    /**
     * Test system backup and restore workflow
     */
    public function testBackupRestoreWorkflow(): void
    {
        // Test data backup (simulate)
        $backupData = [
            'schools' => $this->db->query("SELECT * FROM schools")->fetchAll(),
            'users' => $this->db->query("SELECT * FROM users")->fetchAll(),
            'students' => $this->db->query("SELECT * FROM students")->fetchAll(),
            'classes' => $this->db->query("SELECT * FROM classes")->fetchAll()
        ];
        
        $this->assertCount(2, $backupData['schools']);
        $this->assertCount(4, $backupData['users']); // 2 admins + 2 teachers
        $this->assertCount(6, $backupData['students']); // 3 per school
        $this->assertCount(2, $backupData['classes']); // 1 per school
        
        // Test data integrity
        foreach ($backupData['students'] as $student) {
            $this->assertNotEmpty($student['admission_number']);
            $this->assertNotEmpty($student['first_name']);
            $this->assertNotEmpty($student['school_id']);
        }
        
        // Test selective backup (school-specific)
        $school1Backup = [
            'students' => $this->db->query(
                "SELECT * FROM students WHERE school_id = ?",
                [$this->school1['id']]
            )->fetchAll(),
            'users' => $this->db->query(
                "SELECT * FROM users WHERE school_id = ?",
                [$this->school1['id']]
            )->fetchAll()
        ];
        
        $this->assertCount(3, $school1Backup['students']);
        $this->assertCount(2, $school1Backup['users']);
        
        // Verify all data belongs to school 1
        foreach ($school1Backup['students'] as $student) {
            $this->assertEquals($this->school1['id'], $student['school_id']);
        }
        
        foreach ($school1Backup['users'] as $user) {
            $this->assertEquals($this->school1['id'], $user['school_id']);
        }
    }
    
    /**
     * Test system performance under load
     */
    public function testSystemPerformanceUnderLoad(): void
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        // Simulate bulk operations
        $bulkStudents = [];
        for ($i = 1; $i <= 50; $i++) {
            $bulkStudents[] = [
                'admission_number' => 'BULK' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'first_name' => 'BulkStudent' . $i,
                'last_name' => 'Test',
                'date_of_birth' => '2010-01-01',
                'gender' => $i % 2 == 0 ? 'male' : 'female',
                'guardian_name' => 'Guardian ' . $i,
                'guardian_phone' => '900000' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'admission_date' => date('Y-m-d'),
                'school_id' => $this->school1['id']
            ];
        }
        
        // Bulk insert students
        foreach ($bulkStudents as $student) {
            $this->db->insert('students', $student);
        }
        
        // Test bulk query performance
        $queryStart = microtime(true);
        $allStudents = $this->db->query(
            "SELECT * FROM students WHERE school_id = ?",
            [$this->school1['id']]
        )->fetchAll();
        $queryTime = (microtime(true) - $queryStart) * 1000; // Convert to milliseconds
        
        $this->assertCount(53, $allStudents); // 3 original + 50 bulk
        $this->assertLessThan(100, $queryTime); // Should complete in less than 100ms
        
        // Test bulk attendance marking
        $attendanceDate = date('Y-m-d');
        $attendanceStart = microtime(true);
        
        foreach ($allStudents as $student) {
            $this->db->insert('attendance', [
                'student_id' => $student['id'],
                'attendance_date' => $attendanceDate,
                'status' => 'present',
                'marked_by' => $this->teacher1['id'],
                'school_id' => $this->school1['id']
            ]);
        }
        
        $attendanceTime = (microtime(true) - $attendanceStart) * 1000;
        $this->assertLessThan(500, $attendanceTime); // Should complete in less than 500ms
        
        // Test memory usage
        $endMemory = memory_get_usage();
        $memoryUsed = $endMemory - $startMemory;
        $this->assertLessThan(10 * 1024 * 1024, $memoryUsed); // Less than 10MB
        
        // Test total execution time
        $totalTime = (microtime(true) - $startTime) * 1000;
        $this->assertLessThan(1000, $totalTime); // Less than 1 second
    }
    
    /**
     * Test security and data validation
     */
    public function testSecurityAndDataValidation(): void
    {
        // Test SQL injection prevention (using prepared statements)
        $maliciousInput = "'; DROP TABLE students; --";
        
        $result = $this->db->query(
            "SELECT * FROM students WHERE first_name = ?",
            [$maliciousInput]
        )->fetchAll();
        
        $this->assertEmpty($result); // Should return no results, not cause error
        
        // Verify table still exists
        $tableExists = $this->db->query("SELECT COUNT(*) as count FROM students")->fetch();
        $this->assertGreaterThan(0, $tableExists['count']);
        
        // Test data validation
        $invalidStudent = [
            'admission_number' => '', // Empty admission number
            'first_name' => '',       // Empty first name
            'date_of_birth' => 'invalid-date',
            'gender' => 'invalid-gender',
            'school_id' => 999999     // Non-existent school
        ];
        
        // This should fail due to constraints
        try {
            $this->db->insert('students', $invalidStudent);
            $this->fail('Expected exception for invalid data');
        } catch (\Exception $e) {
            $this->assertStringContains('cannot be null', $e->getMessage());
        }
        
        // Test email validation format
        $invalidEmail = 'not-an-email';
        $validEmail = 'test@example.com';
        
        $this->assertFalse(filter_var($invalidEmail, FILTER_VALIDATE_EMAIL));
        $this->assertNotFalse(filter_var($validEmail, FILTER_VALIDATE_EMAIL));
        
        // Test phone number format
        $validPhone = '1234567890';
        $invalidPhone = '123';
        
        $this->assertEquals(10, strlen($validPhone));
        $this->assertNotEquals(10, strlen($invalidPhone));
        
        // Test password strength
        $weakPassword = '123';
        $strongPassword = 'StrongP@ssw0rd123';
        
        $this->assertLessThan(8, strlen($weakPassword));
        $this->assertGreaterThanOrEqual(8, strlen($strongPassword));
        $this->assertTrue(preg_match('/[A-Z]/', $strongPassword)); // Uppercase
        $this->assertTrue(preg_match('/[a-z]/', $strongPassword)); // Lowercase
        $this->assertTrue(preg_match('/[0-9]/', $strongPassword)); // Number
        $this->assertTrue(preg_match('/[^A-Za-z0-9]/', $strongPassword)); // Special char
    }
    
    /**
     * Test system error handling and recovery
     */
    public function testErrorHandlingAndRecovery(): void
    {
        // Test database connection error handling
        try {
            $invalidDb = new Database([
                'host' => 'invalid-host',
                'database' => 'invalid-db',
                'username' => 'invalid-user',
                'password' => 'invalid-pass'
            ]);
            $this->fail('Expected database connection exception');
        } catch (\Exception $e) {
            $this->assertStringContains('Connection failed', $e->getMessage());
        }
        
        // Test transaction rollback
        $this->db->beginTransaction();
        
        try {
            // Insert valid data
            $studentId = $this->db->insert('students', [
                'admission_number' => 'ROLLBACK001',
                'first_name' => 'Rollback',
                'last_name' => 'Test',
                'date_of_birth' => '2010-01-01',
                'gender' => 'male',
                'guardian_name' => 'Guardian',
                'guardian_phone' => '1234567890',
                'admission_date' => date('Y-m-d'),
                'school_id' => $this->school1['id']
            ]);
            
            // Force an error
            $this->db->insert('students', [
                'admission_number' => 'ROLLBACK001', // Duplicate admission number
                'first_name' => 'Another',
                'last_name' => 'Student',
                'date_of_birth' => '2010-01-01',
                'gender' => 'female',
                'guardian_name' => 'Guardian',
                'guardian_phone' => '1234567890',
                'admission_date' => date('Y-m-d'),
                'school_id' => $this->school1['id']
            ]);
            
            $this->db->commit();
            $this->fail('Expected duplicate key exception');
            
        } catch (\Exception $e) {
            $this->db->rollback();
            
            // Verify rollback worked
            $student = $this->db->query(
                "SELECT * FROM students WHERE admission_number = 'ROLLBACK001'"
            )->fetch();
            
            $this->assertFalse($student); // Should not exist due to rollback
        }
        
        // Test graceful error handling
        $this->expectException(\Exception::class);
        $this->db->query("SELECT * FROM non_existent_table");
    }
    
    /**
     * Test system cleanup and maintenance
     */
    public function testSystemCleanupAndMaintenance(): void
    {
        // Create old test data
        $oldDate = date('Y-m-d', strtotime('-60 days'));
        
        // Insert old attendance records
        foreach ($this->students1 as $student) {
            $this->db->insert('attendance', [
                'student_id' => $student['id'],
                'attendance_date' => $oldDate,
                'status' => 'present',
                'marked_by' => $this->teacher1['id'],
                'school_id' => $this->school1['id']
            ]);
        }
        
        // Count total attendance records
        $totalRecords = $this->db->query("SELECT COUNT(*) as count FROM attendance")->fetch();
        $initialCount = $totalRecords['count'];
        
        // Simulate cleanup of old records (older than 30 days)
        $this->db->execute(
            "DELETE FROM attendance WHERE attendance_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
        );
        
        // Verify cleanup
        $remainingRecords = $this->db->query("SELECT COUNT(*) as count FROM attendance")->fetch();
        $this->assertLessThan($initialCount, $remainingRecords['count']);
        
        // Test database optimization
        $this->db->execute("OPTIMIZE TABLE students");
        $this->db->execute("OPTIMIZE TABLE attendance");
        
        // Verify tables are still functional
        $studentCount = $this->db->query("SELECT COUNT(*) as count FROM students")->fetch();
        $this->assertGreaterThan(0, $studentCount['count']);
        
        // Test index usage
        $explainResult = $this->db->query(
            "EXPLAIN SELECT * FROM students WHERE school_id = ?",
            [$this->school1['id']]
        )->fetch();
        
        $this->assertNotNull($explainResult);
    }
}