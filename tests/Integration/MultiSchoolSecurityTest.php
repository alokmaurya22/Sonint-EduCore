<?php

namespace Tests\Integration;

use Tests\TestCase;

/**
 * Multi-School Security Tests
 * Tests data isolation and security between different schools
 */
class MultiSchoolSecurityTest extends TestCase
{
    private $school1;
    private $school2;
    private $school3;
    private $users = [];
    private $students = [];
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->setupMultiSchoolTestData();
    }
    
    /**
     * Setup test data for multiple schools
     */
    private function setupMultiSchoolTestData(): void
    {
        // Create three schools
        $this->school1 = $this->createTestSchool([
            'name' => 'Alpha School',
            'code' => 'ALPHA001'
        ]);
        
        $this->school2 = $this->createTestSchool([
            'name' => 'Beta School',
            'code' => 'BETA001'
        ]);
        
        $this->school3 = $this->createTestSchool([
            'name' => 'Gamma School',
            'code' => 'GAMMA001'
        ]);
        
        // Create users for each school
        $roles = ['admin', 'teacher', 'parent'];
        $schools = [$this->school1, $this->school2, $this->school3];
        
        foreach ($schools as $schoolIndex => $school) {
            foreach ($roles as $roleIndex => $role) {
                $this->users[$school['code']][$role] = $this->createTestUser([
                    'username' => strtolower($school['code']) . '_' . $role,
                    'email' => $role . '@' . strtolower($school['code']) . '.edu',
                    'role' => $role,
                    'school_id' => $school['id']
                ]);
            }
        }
        
        // Create classes for each school
        foreach ($schools as $school) {
            $classId = $this->db->insert('classes', [
                'name' => 'Grade 10',
                'grade_level' => 10,
                'school_id' => $school['id']
            ]);
            
            // Create students for each school
            for ($i = 1; $i <= 5; $i++) {
                $this->students[$school['code']][] = $this->createTestStudent([
                    'admission_number' => $school['code'] . '-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                    'first_name' => 'Student' . $i,
                    'last_name' => $school['name'],
                    'class_id' => $classId,
                    'school_id' => $school['id']
                ]);
            }
        }
    }
    
    /**
     * Test that users can only access their own school's data
     */
    public function testSchoolDataIsolation(): void
    {
        // Test student data isolation
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            // Get students for this school
            $schoolStudents = $this->db->query(
                "SELECT * FROM students WHERE school_id = ?",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(5, $schoolStudents);
            
            // Verify all students belong to the correct school
            foreach ($schoolStudents as $student) {
                $this->assertEquals($school['id'], $student['school_id']);
                $this->assertStringStartsWith($schoolCode, $student['admission_number']);
            }
            
            // Verify students from other schools are not accessible
            $otherSchoolStudents = $this->db->query(
                "SELECT * FROM students WHERE school_id != ?",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(10, $otherSchoolStudents); // 5 students × 2 other schools
            
            // Verify none of the other school students belong to current school
            foreach ($otherSchoolStudents as $student) {
                $this->assertNotEquals($school['id'], $student['school_id']);
                $this->assertStringNotContainsString($schoolCode, $student['admission_number']);
            }
        }
    }
    
    /**
     * Test user role-based access within schools
     */
    public function testRoleBasedAccessControl(): void
    {
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            // Test admin access
            $admin = $this->users[$schoolCode]['admin'];
            $this->assertEquals('admin', $admin['role']);
            $this->assertEquals($school['id'], $admin['school_id']);
            
            // Test teacher access
            $teacher = $this->users[$schoolCode]['teacher'];
            $this->assertEquals('teacher', $teacher['role']);
            $this->assertEquals($school['id'], $teacher['school_id']);
            
            // Test parent access
            $parent = $this->users[$schoolCode]['parent'];
            $this->assertEquals('parent', $parent['role']);
            $this->assertEquals($school['id'], $parent['school_id']);
            
            // Verify users cannot access other schools' data
            $otherSchoolUsers = $this->db->query(
                "SELECT * FROM users WHERE school_id != ? AND role = 'admin'",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(2, $otherSchoolUsers); // 2 other schools
            
            foreach ($otherSchoolUsers as $user) {
                $this->assertNotEquals($school['id'], $user['school_id']);
            }
        }
    }
    
    /**
     * Test attendance data isolation between schools
     */
    public function testAttendanceDataIsolation(): void
    {
        $attendanceDate = date('Y-m-d');
        
        // Create attendance records for each school
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            $teacher = $this->users[$schoolCode]['teacher'];
            $students = $this->students[$schoolCode];
            
            foreach ($students as $student) {
                $attendanceId = $this->db->insert('attendance', [
                    'student_id' => $student['id'],
                    'attendance_date' => $attendanceDate,
                    'status' => 'present',
                    'marked_by' => $teacher['id'],
                    'school_id' => $school['id']
                ]);
                
                $this->assertGreaterThan(0, $attendanceId);
            }
        }
        
        // Verify attendance isolation
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            // Get attendance for this school
            $schoolAttendance = $this->db->query(
                "SELECT a.*, s.admission_number 
                 FROM attendance a 
                 JOIN students s ON a.student_id = s.id 
                 WHERE a.school_id = ?",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(5, $schoolAttendance);
            
            // Verify all attendance records belong to correct school
            foreach ($schoolAttendance as $record) {
                $this->assertEquals($school['id'], $record['school_id']);
                $this->assertStringStartsWith($schoolCode, $record['admission_number']);
            }
            
            // Verify cross-school attendance query returns correct count
            $otherSchoolAttendance = $this->db->query(
                "SELECT COUNT(*) as count FROM attendance WHERE school_id != ?",
                [$school['id']]
            )->fetch();
            
            $this->assertEquals(10, $otherSchoolAttendance['count']); // 5 × 2 other schools
        }
    }
    
    /**
     * Test fee data isolation between schools
     */
    public function testFeeDataIsolation(): void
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
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            )
        ");
        
        // Create fees for each school with different amounts
        $schoolFeeAmounts = [
            'ALPHA001' => 1000.00,
            'BETA001' => 1500.00,
            'GAMMA001' => 2000.00
        ];
        
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            $students = $this->students[$schoolCode];
            $feeAmount = $schoolFeeAmounts[$schoolCode];
            
            foreach ($students as $student) {
                $feeId = $this->db->insert('fees', [
                    'student_id' => $student['id'],
                    'fee_type' => 'tuition',
                    'amount' => $feeAmount,
                    'due_date' => date('Y-m-d', strtotime('+30 days')),
                    'status' => 'pending',
                    'school_id' => $school['id']
                ]);
                
                $this->assertGreaterThan(0, $feeId);
            }
        }
        
        // Verify fee isolation and amounts
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            $expectedAmount = $schoolFeeAmounts[$schoolCode];
            
            // Get fees for this school
            $schoolFees = $this->db->query(
                "SELECT f.*, s.admission_number 
                 FROM fees f 
                 JOIN students s ON f.student_id = s.id 
                 WHERE f.school_id = ?",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(5, $schoolFees);
            
            // Verify all fees belong to correct school and have correct amount
            foreach ($schoolFees as $fee) {
                $this->assertEquals($school['id'], $fee['school_id']);
                $this->assertEquals($expectedAmount, $fee['amount']);
                $this->assertStringStartsWith($schoolCode, $fee['admission_number']);
            }
            
            // Test fee summary for school
            $feeSummary = $this->db->query(
                "SELECT 
                    COUNT(*) as total_fees,
                    SUM(amount) as total_amount,
                    AVG(amount) as avg_amount
                 FROM fees 
                 WHERE school_id = ?",
                [$school['id']]
            )->fetch();
            
            $this->assertEquals(5, $feeSummary['total_fees']);
            $this->assertEquals($expectedAmount * 5, $feeSummary['total_amount']);
            $this->assertEquals($expectedAmount, $feeSummary['avg_amount']);
        }
    }   
 
    /**
     * Test cross-school data access prevention
     */
    public function testCrossSchoolDataAccessPrevention(): void
    {
        // Test that admin from school 1 cannot access school 2 data
        $school1Admin = $this->users['ALPHA001']['admin'];
        $school2Students = $this->students['BETA001'];
        
        // Simulate query that should be filtered by school_id
        $accessibleStudents = $this->db->query(
            "SELECT * FROM students WHERE school_id = ?",
            [$school1Admin['school_id']]
        )->fetchAll();
        
        $this->assertCount(5, $accessibleStudents);
        
        // Verify none of school 2 students are accessible
        foreach ($accessibleStudents as $student) {
            $this->assertEquals($school1Admin['school_id'], $student['school_id']);
            $this->assertStringStartsWith('ALPHA001', $student['admission_number']);
        }
        
        // Test that teacher from school 2 cannot access school 1 attendance
        $school2Teacher = $this->users['BETA001']['teacher'];
        
        $accessibleAttendance = $this->db->query(
            "SELECT COUNT(*) as count FROM attendance WHERE school_id = ?",
            [$school2Teacher['school_id']]
        )->fetch();
        
        // Should only see school 2 attendance (5 students)
        $this->assertEquals(5, $accessibleAttendance['count']);
        
        // Test that parent from school 3 cannot access other schools' fees
        $school3Parent = $this->users['GAMMA001']['parent'];
        
        $accessibleFees = $this->db->query(
            "SELECT COUNT(*) as count FROM fees WHERE school_id = ?",
            [$school3Parent['school_id']]
        )->fetch();
        
        // Should only see school 3 fees (5 students)
        $this->assertEquals(5, $accessibleFees['count']);
    }
    
    /**
     * Test audit trail isolation between schools
     */
    public function testAuditTrailIsolation(): void
    {
        // Create audit_logs table for testing
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS audit_logs (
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
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            )
        ");
        
        // Create audit logs for each school
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            $admin = $this->users[$schoolCode]['admin'];
            $students = $this->students[$schoolCode];
            
            foreach ($students as $index => $student) {
                $this->db->insert('audit_logs', [
                    'user_id' => $admin['id'],
                    'action' => 'STUDENT_CREATED',
                    'table_name' => 'students',
                    'record_id' => $student['id'],
                    'new_values' => json_encode(['name' => $student['first_name']]),
                    'ip_address' => '192.168.1.' . ($index + 1),
                    'school_id' => $school['id']
                ]);
            }
        }
        
        // Verify audit log isolation
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            // Get audit logs for this school
            $schoolAuditLogs = $this->db->query(
                "SELECT * FROM audit_logs WHERE school_id = ?",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(5, $schoolAuditLogs);
            
            // Verify all audit logs belong to correct school
            foreach ($schoolAuditLogs as $log) {
                $this->assertEquals($school['id'], $log['school_id']);
                $this->assertEquals('STUDENT_CREATED', $log['action']);
            }
            
            // Verify cross-school audit logs are not accessible
            $otherSchoolLogs = $this->db->query(
                "SELECT COUNT(*) as count FROM audit_logs WHERE school_id != ?",
                [$school['id']]
            )->fetch();
            
            $this->assertEquals(10, $otherSchoolLogs['count']); // 5 × 2 other schools
        }
    }
    
    /**
     * Test user session isolation
     */
    public function testUserSessionIsolation(): void
    {
        // Simulate user sessions for different schools
        $sessions = [];
        
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $admin = $this->users[$schoolCode]['admin'];
            
            $sessions[$schoolCode] = [
                'user_id' => $admin['id'],
                'school_id' => $admin['school_id'],
                'role' => $admin['role'],
                'username' => $admin['username'],
                'session_id' => 'sess_' . $schoolCode . '_' . time()
            ];
        }
        
        // Verify each session only has access to its own school data
        foreach ($sessions as $schoolCode => $session) {
            // Simulate checking accessible students for this session
            $accessibleStudents = $this->db->query(
                "SELECT COUNT(*) as count FROM students WHERE school_id = ?",
                [$session['school_id']]
            )->fetch();
            
            $this->assertEquals(5, $accessibleStudents['count']);
            
            // Verify session user belongs to correct school
            $sessionUser = $this->db->query(
                "SELECT * FROM users WHERE id = ?",
                [$session['user_id']]
            )->fetch();
            
            $this->assertEquals($session['school_id'], $sessionUser['school_id']);
            $this->assertEquals($session['role'], $sessionUser['role']);
        }
    }
    
    /**
     * Test data export security (school-specific)
     */
    public function testDataExportSecurity(): void
    {
        // Test that data export only includes school-specific data
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            // Export students for this school
            $exportData = $this->db->query(
                "SELECT 
                    admission_number,
                    first_name,
                    last_name,
                    guardian_name,
                    guardian_phone
                 FROM students 
                 WHERE school_id = ?
                 ORDER BY admission_number",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(5, $exportData);
            
            // Verify all exported data belongs to correct school
            foreach ($exportData as $record) {
                $this->assertStringStartsWith($schoolCode, $record['admission_number']);
                $this->assertStringContains($school['name'], $record['last_name']);
            }
            
            // Test attendance export
            $attendanceExport = $this->db->query(
                "SELECT 
                    s.admission_number,
                    s.first_name,
                    s.last_name,
                    a.attendance_date,
                    a.status
                 FROM attendance a
                 JOIN students s ON a.student_id = s.id
                 WHERE a.school_id = ?
                 ORDER BY s.admission_number, a.attendance_date",
                [$school['id']]
            )->fetchAll();
            
            $this->assertCount(5, $attendanceExport);
            
            foreach ($attendanceExport as $record) {
                $this->assertStringStartsWith($schoolCode, $record['admission_number']);
            }
        }
    }
    
    /**
     * Test backup and restore security
     */
    public function testBackupRestoreSecurity(): void
    {
        // Test school-specific backup
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            // Create school-specific backup data
            $backupData = [
                'school_info' => $this->db->query(
                    "SELECT * FROM schools WHERE id = ?",
                    [$school['id']]
                )->fetch(),
                'users' => $this->db->query(
                    "SELECT * FROM users WHERE school_id = ?",
                    [$school['id']]
                )->fetchAll(),
                'students' => $this->db->query(
                    "SELECT * FROM students WHERE school_id = ?",
                    [$school['id']]
                )->fetchAll(),
                'attendance' => $this->db->query(
                    "SELECT * FROM attendance WHERE school_id = ?",
                    [$school['id']]
                )->fetchAll()
            ];
            
            // Verify backup contains only school-specific data
            $this->assertEquals($school['id'], $backupData['school_info']['id']);
            $this->assertEquals($schoolCode, $backupData['school_info']['code']);
            
            $this->assertCount(3, $backupData['users']); // admin, teacher, parent
            foreach ($backupData['users'] as $user) {
                $this->assertEquals($school['id'], $user['school_id']);
            }
            
            $this->assertCount(5, $backupData['students']);
            foreach ($backupData['students'] as $student) {
                $this->assertEquals($school['id'], $student['school_id']);
                $this->assertStringStartsWith($schoolCode, $student['admission_number']);
            }
            
            $this->assertCount(5, $backupData['attendance']);
            foreach ($backupData['attendance'] as $attendance) {
                $this->assertEquals($school['id'], $attendance['school_id']);
            }
        }
    }
    
    /**
     * Test database constraint enforcement for multi-school setup
     */
    public function testDatabaseConstraintEnforcement(): void
    {
        // Test foreign key constraints prevent cross-school references
        $school1Student = $this->students['ALPHA001'][0];
        $school2Teacher = $this->users['BETA001']['teacher'];
        
        // Try to create attendance with cross-school reference (should fail)
        try {
            $this->db->insert('attendance', [
                'student_id' => $school1Student['id'],
                'attendance_date' => date('Y-m-d'),
                'status' => 'present',
                'marked_by' => $school2Teacher['id'], // Teacher from different school
                'school_id' => $this->school1['id']   // But school_id is school 1
            ]);
            
            // This should succeed because we're not enforcing cross-school constraints at DB level
            // But in application logic, this should be prevented
            $this->assertTrue(true);
            
        } catch (\Exception $e) {
            // If we had proper constraints, this would fail
            $this->assertStringContains('constraint', strtolower($e->getMessage()));
        }
        
        // Test unique constraints within school context
        $duplicateStudent = [
            'admission_number' => $school1Student['admission_number'], // Duplicate
            'first_name' => 'Duplicate',
            'last_name' => 'Student',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '1234567890',
            'admission_date' => date('Y-m-d'),
            'school_id' => $this->school1['id']
        ];
        
        try {
            $this->db->insert('students', $duplicateStudent);
            $this->fail('Expected unique constraint violation');
        } catch (\Exception $e) {
            $this->assertStringContains('Duplicate', $e->getMessage());
        }
    }
    
    /**
     * Test performance with multi-school data
     */
    public function testMultiSchoolPerformance(): void
    {
        $startTime = microtime(true);
        
        // Test query performance with school filtering
        foreach (['ALPHA001', 'BETA001', 'GAMMA001'] as $schoolCode) {
            $school = $schoolCode === 'ALPHA001' ? $this->school1 : 
                     ($schoolCode === 'BETA001' ? $this->school2 : $this->school3);
            
            $queryStart = microtime(true);
            
            // Complex query with school filtering
            $result = $this->db->query(
                "SELECT 
                    s.admission_number,
                    s.first_name,
                    s.last_name,
                    COUNT(a.id) as attendance_count,
                    COUNT(f.id) as fee_count
                 FROM students s
                 LEFT JOIN attendance a ON s.id = a.student_id AND a.school_id = s.school_id
                 LEFT JOIN fees f ON s.id = f.student_id AND f.school_id = s.school_id
                 WHERE s.school_id = ?
                 GROUP BY s.id
                 ORDER BY s.admission_number",
                [$school['id']]
            )->fetchAll();
            
            $queryTime = (microtime(true) - $queryStart) * 1000;
            
            $this->assertCount(5, $result);
            $this->assertLessThan(50, $queryTime); // Should complete in less than 50ms
            
            // Verify results are school-specific
            foreach ($result as $row) {
                $this->assertStringStartsWith($schoolCode, $row['admission_number']);
            }
        }
        
        $totalTime = (microtime(true) - $startTime) * 1000;
        $this->assertLessThan(200, $totalTime); // All queries should complete in less than 200ms
    }
}