<?php

namespace Tests\Integration;

use Tests\TestCase;

/**
 * End-to-End Workflow Tests
 * Tests complete user workflows from start to finish
 */
class EndToEndWorkflowTest extends TestCase
{
    private $school;
    private $admin;
    private $teacher;
    private $parent;
    private $student;
    private $class;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->setupWorkflowTestData();
    }
    
    /**
     * Setup test data for workflow testing
     */
    private function setupWorkflowTestData(): void
    {
        // Create school
        $this->school = $this->createTestSchool([
            'name' => 'Workflow Test School',
            'code' => 'WTS001'
        ]);
        
        // Create admin user
        $this->admin = $this->createTestUser([
            'username' => 'admin',
            'email' => 'admin@wts.edu',
            'role' => 'admin',
            'school_id' => $this->school['id']
        ]);
        
        // Create teacher user
        $this->teacher = $this->createTestUser([
            'username' => 'teacher',
            'email' => 'teacher@wts.edu',
            'role' => 'teacher',
            'school_id' => $this->school['id']
        ]);
        
        // Create parent user
        $this->parent = $this->createTestUser([
            'username' => 'parent',
            'email' => 'parent@wts.edu',
            'role' => 'parent',
            'school_id' => $this->school['id']
        ]);
        
        // Create class
        $this->class = $this->db->insert('classes', [
            'name' => 'Grade 9A',
            'grade_level' => 9,
            'school_id' => $this->school['id']
        ]);
        
        // Create student user
        $studentUser = $this->createTestUser([
            'username' => 'student',
            'email' => 'student@wts.edu',
            'role' => 'student',
            'school_id' => $this->school['id']
        ]);
        
        // Create student record
        $this->student = $this->createTestStudent([
            'user_id' => $studentUser['id'],
            'admission_number' => 'WTS001-001',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'class_id' => $this->class,
            'school_id' => $this->school['id'],
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '1234567890',
            'guardian_email' => 'parent@wts.edu'
        ]);
    }
    
    /**
     * Test complete student admission workflow
     */
    public function testCompleteStudentAdmissionWorkflow(): void
    {
        // Step 1: Admin creates new student admission
        $newStudentData = [
            'admission_number' => 'WTS001-002',
            'first_name' => 'Alice',
            'last_name' => 'Smith',
            'date_of_birth' => '2010-03-15',
            'gender' => 'female',
            'class_id' => $this->class,
            'guardian_name' => 'Bob Smith',
            'guardian_phone' => '9876543210',
            'guardian_email' => 'bob.smith@example.com',
            'address' => '123 Main St, City, State',
            'admission_date' => date('Y-m-d'),
            'school_id' => $this->school['id']
        ];
        
        $newStudentId = $this->db->insert('students', $newStudentData);
        $this->assertGreaterThan(0, $newStudentId);
        
        // Step 2: Create user account for student
        $studentUser = $this->createTestUser([
            'username' => 'alice.smith',
            'email' => 'alice.smith@wts.edu',
            'role' => 'student',
            'school_id' => $this->school['id']
        ]);
        
        // Link user to student record
        $this->db->update('students', ['user_id' => $studentUser['id']], ['id' => $newStudentId]);
        
        // Step 3: Create parent user account
        $parentUser = $this->createTestUser([
            'username' => 'bob.smith',
            'email' => 'bob.smith@example.com',
            'role' => 'parent',
            'school_id' => $this->school['id']
        ]);
        
        // Step 4: Verify student admission is complete
        $admittedStudent = $this->db->query(
            "SELECT s.*, u.username, u.email 
             FROM students s 
             JOIN users u ON s.user_id = u.id 
             WHERE s.id = ?",
            [$newStudentId]
        )->fetch();
        
        $this->assertEquals('WTS001-002', $admittedStudent['admission_number']);
        $this->assertEquals('Alice', $admittedStudent['first_name']);
        $this->assertEquals('alice.smith', $admittedStudent['username']);
        $this->assertEquals('active', $admittedStudent['status']);
        
        // Step 5: Verify parent can access student information
        $parentAccessibleStudents = $this->db->query(
            "SELECT * FROM students 
             WHERE school_id = ? AND guardian_email = ?",
            [$this->school['id'], 'bob.smith@example.com']
        )->fetchAll();
        
        $this->assertCount(1, $parentAccessibleStudents);
        $this->assertEquals($newStudentId, $parentAccessibleStudents[0]['id']);
    }
    
    /**
     * Test complete attendance workflow
     */
    public function testCompleteAttendanceWorkflow(): void
    {
        // Step 1: Teacher marks daily attendance
        $attendanceDate = date('Y-m-d');
        
        $attendanceId = $this->db->insert('attendance', [
            'student_id' => $this->student['id'],
            'attendance_date' => $attendanceDate,
            'status' => 'present',
            'marked_by' => $this->teacher['id'],
            'school_id' => $this->school['id']
        ]);
        
        $this->assertGreaterThan(0, $attendanceId);
        
        // Step 2: Verify attendance was recorded
        $recordedAttendance = $this->db->query(
            "SELECT * FROM attendance WHERE id = ?",
            [$attendanceId]
        )->fetch();
        
        $this->assertEquals($this->student['id'], $recordedAttendance['student_id']);
        $this->assertEquals('present', $recordedAttendance['status']);
        $this->assertEquals($attendanceDate, $recordedAttendance['attendance_date']);
        
        // Step 3: Generate attendance report
        $attendanceReport = $this->db->query(
            "SELECT 
                s.admission_number,
                s.first_name,
                s.last_name,
                COUNT(a.id) as total_days,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
                ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 2) as attendance_percentage
             FROM students s
             LEFT JOIN attendance a ON s.id = a.student_id
             WHERE s.school_id = ? AND s.id = ?
             GROUP BY s.id",
            [$this->school['id'], $this->student['id']]
        )->fetch();
        
        $this->assertEquals('WTS001-001', $attendanceReport['admission_number']);
        $this->assertEquals(1, $attendanceReport['total_days']);
        $this->assertEquals(1, $attendanceReport['present_days']);
        $this->assertEquals(100.00, $attendanceReport['attendance_percentage']);
        
        // Step 4: Parent views attendance
        $parentAttendanceView = $this->db->query(
            "SELECT a.attendance_date, a.status, s.first_name, s.last_name
             FROM attendance a
             JOIN students s ON a.student_id = s.id
             WHERE s.guardian_email = ? AND a.school_id = ?
             ORDER BY a.attendance_date DESC",
            [$this->student['guardian_email'], $this->school['id']]
        )->fetchAll();
        
        $this->assertCount(1, $parentAttendanceView);
        $this->assertEquals('present', $parentAttendanceView[0]['status']);
        $this->assertEquals($attendanceDate, $parentAttendanceView[0]['attendance_date']);
        
        // Step 5: Admin views school-wide attendance summary
        $schoolAttendanceSummary = $this->db->query(
            "SELECT 
                COUNT(DISTINCT s.id) as total_students,
                COUNT(a.id) as total_attendance_records,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as total_present,
                ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 2) as overall_attendance_rate
             FROM students s
             LEFT JOIN attendance a ON s.id = a.student_id
             WHERE s.school_id = ? AND a.attendance_date = ?",
            [$this->school['id'], $attendanceDate]
        )->fetch();
        
        $this->assertEquals(1, $schoolAttendanceSummary['total_students']);
        $this->assertEquals(1, $schoolAttendanceSummary['total_attendance_records']);
        $this->assertEquals(100.00, $schoolAttendanceSummary['overall_attendance_rate']);
    }
    
    /**
     * Test complete fee management workflow
     */
    public function testCompleteFeeManagementWorkflow(): void
    {
        // Create required tables
        $this->createFeeManagementTables();
        
        // Step 1: Admin creates fee structure
        $feeTypes = [
            ['type' => 'tuition', 'amount' => 1000.00, 'description' => 'Monthly tuition fee'],
            ['type' => 'exam', 'amount' => 200.00, 'description' => 'Examination fee'],
            ['type' => 'transport', 'amount' => 300.00, 'description' => 'Transportation fee']
        ];
        
        $createdFees = [];
        foreach ($feeTypes as $feeType) {
            $feeId = $this->db->insert('fees', [
                'student_id' => $this->student['id'],
                'fee_type' => $feeType['type'],
                'amount' => $feeType['amount'],
                'due_date' => date('Y-m-d', strtotime('+30 days')),
                'status' => 'pending',
                'description' => $feeType['description'],
                'school_id' => $this->school['id']
            ]);
            
            $createdFees[] = $feeId;
            $this->assertGreaterThan(0, $feeId);
        }
        
        // Step 2: Parent views pending fees
        $pendingFees = $this->db->query(
            "SELECT f.*, s.first_name, s.last_name
             FROM fees f
             JOIN students s ON f.student_id = s.id
             WHERE s.guardian_email = ? AND f.status = 'pending' AND f.school_id = ?
             ORDER BY f.due_date",
            [$this->student['guardian_email'], $this->school['id']]
        )->fetchAll();
        
        $this->assertCount(3, $pendingFees);
        $totalPendingAmount = array_sum(array_column($pendingFees, 'amount'));
        $this->assertEquals(1500.00, $totalPendingAmount);
        
        // Step 3: Parent makes payment
        $feeToPayId = $createdFees[0]; // Pay tuition fee
        $transactionId = 'TXN' . time() . rand(1000, 9999);
        
        $paymentId = $this->db->insert('transactions', [
            'fee_id' => $feeToPayId,
            'transaction_id' => $transactionId,
            'amount' => 1000.00,
            'payment_method' => 'upi',
            'payment_status' => 'success',
            'processed_at' => date('Y-m-d H:i:s'),
            'school_id' => $this->school['id']
        ]);
        
        $this->assertGreaterThan(0, $paymentId);
        
        // Update fee status
        $this->db->update('fees', ['status' => 'paid'], ['id' => $feeToPayId]);
        
        // Step 4: Verify payment was processed
        $paidFee = $this->db->query(
            "SELECT f.*, t.transaction_id, t.payment_status
             FROM fees f
             JOIN transactions t ON f.id = t.fee_id
             WHERE f.id = ?",
            [$feeToPayId]
        )->fetch();
        
        $this->assertEquals('paid', $paidFee['status']);
        $this->assertEquals($transactionId, $paidFee['transaction_id']);
        $this->assertEquals('success', $paidFee['payment_status']);
        
        // Step 5: Generate fee report
        $feeReport = $this->db->query(
            "SELECT 
                s.admission_number,
                s.first_name,
                s.last_name,
                COUNT(f.id) as total_fees,
                SUM(f.amount) as total_amount,
                SUM(CASE WHEN f.status = 'paid' THEN f.amount ELSE 0 END) as paid_amount,
                SUM(CASE WHEN f.status = 'pending' THEN f.amount ELSE 0 END) as pending_amount
             FROM students s
             LEFT JOIN fees f ON s.id = f.student_id
             WHERE s.school_id = ? AND s.id = ?
             GROUP BY s.id",
            [$this->school['id'], $this->student['id']]
        )->fetch();
        
        $this->assertEquals(3, $feeReport['total_fees']);
        $this->assertEquals(1500.00, $feeReport['total_amount']);
        $this->assertEquals(1000.00, $feeReport['paid_amount']);
        $this->assertEquals(500.00, $feeReport['pending_amount']);
        
        // Step 6: Admin views payment summary
        $paymentSummary = $this->db->query(
            "SELECT 
                COUNT(DISTINCT f.student_id) as students_with_fees,
                COUNT(f.id) as total_fees,
                SUM(f.amount) as total_fee_amount,
                COUNT(t.id) as total_transactions,
                SUM(t.amount) as total_payments
             FROM fees f
             LEFT JOIN transactions t ON f.id = t.fee_id AND t.payment_status = 'success'
             WHERE f.school_id = ?",
            [$this->school['id']]
        )->fetch();
        
        $this->assertEquals(1, $paymentSummary['students_with_fees']);
        $this->assertEquals(3, $paymentSummary['total_fees']);
        $this->assertEquals(1500.00, $paymentSummary['total_fee_amount']);
        $this->assertEquals(1, $paymentSummary['total_transactions']);
        $this->assertEquals(1000.00, $paymentSummary['total_payments']);
    }    
  
  /**
     * Test complete examination workflow
     */
    public function testCompleteExaminationWorkflow(): void
    {
        // Create required tables
        $this->createExaminationTables();
        
        // Step 1: Admin creates exam
        $examId = $this->db->insert('exams', [
            'name' => 'Mid Term Examination',
            'exam_type' => 'mid_term',
            'class_id' => $this->class,
            'start_date' => date('Y-m-d', strtotime('+7 days')),
            'end_date' => date('Y-m-d', strtotime('+14 days')),
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $this->school['id']
        ]);
        
        $this->assertGreaterThan(0, $examId);
        
        // Step 2: Create subjects for the class
        $subjects = [
            ['name' => 'Mathematics', 'code' => 'MATH'],
            ['name' => 'English', 'code' => 'ENG'],
            ['name' => 'Science', 'code' => 'SCI']
        ];
        
        $createdSubjects = [];
        foreach ($subjects as $subject) {
            $subjectId = $this->db->insert('subjects', [
                'name' => $subject['name'],
                'code' => $subject['code'],
                'class_id' => $this->class,
                'teacher_id' => $this->teacher['id'],
                'school_id' => $this->school['id']
            ]);
            
            $createdSubjects[] = $subjectId;
            $this->assertGreaterThan(0, $subjectId);
        }
        
        // Step 3: Teacher enters marks
        $marks = [85, 78, 92]; // Marks for Math, English, Science
        
        foreach ($createdSubjects as $index => $subjectId) {
            $resultId = $this->db->insert('exam_results', [
                'exam_id' => $examId,
                'student_id' => $this->student['id'],
                'subject_id' => $subjectId,
                'marks_obtained' => $marks[$index],
                'max_marks' => 100,
                'grade' => $this->calculateGrade($marks[$index]),
                'school_id' => $this->school['id']
            ]);
            
            $this->assertGreaterThan(0, $resultId);
        }
        
        // Step 4: Generate marksheet
        $marksheet = $this->db->query(
            "SELECT 
                s.admission_number,
                s.first_name,
                s.last_name,
                e.name as exam_name,
                e.exam_type,
                sub.name as subject_name,
                er.marks_obtained,
                er.max_marks,
                er.grade
             FROM exam_results er
             JOIN students s ON er.student_id = s.id
             JOIN exams e ON er.exam_id = e.id
             JOIN subjects sub ON er.subject_id = sub.id
             WHERE er.student_id = ? AND er.exam_id = ? AND er.school_id = ?
             ORDER BY sub.name",
            [$this->student['id'], $examId, $this->school['id']]
        )->fetchAll();
        
        $this->assertCount(3, $marksheet);
        
        $totalMarks = array_sum(array_column($marksheet, 'marks_obtained'));
        $maxMarks = array_sum(array_column($marksheet, 'max_marks'));
        $percentage = ($totalMarks / $maxMarks) * 100;
        
        $this->assertEquals(255, $totalMarks); // 85 + 78 + 92
        $this->assertEquals(300, $maxMarks);   // 100 * 3
        $this->assertEquals(85.0, $percentage);
        
        // Step 5: Calculate class ranking
        $classRanking = $this->db->query(
            "SELECT 
                s.admission_number,
                s.first_name,
                s.last_name,
                SUM(er.marks_obtained) as total_marks,
                ROUND((SUM(er.marks_obtained) / SUM(er.max_marks)) * 100, 2) as percentage,
                RANK() OVER (ORDER BY SUM(er.marks_obtained) DESC) as rank_position
             FROM exam_results er
             JOIN students s ON er.student_id = s.id
             WHERE er.exam_id = ? AND er.school_id = ?
             GROUP BY s.id
             ORDER BY total_marks DESC",
            [$examId, $this->school['id']]
        )->fetchAll();
        
        $this->assertCount(1, $classRanking); // Only one student
        $this->assertEquals(1, $classRanking[0]['rank_position']);
        $this->assertEquals(85.0, $classRanking[0]['percentage']);
        
        // Step 6: Parent views results
        $parentResultView = $this->db->query(
            "SELECT 
                e.name as exam_name,
                sub.name as subject_name,
                er.marks_obtained,
                er.max_marks,
                er.grade,
                ROUND((er.marks_obtained / er.max_marks) * 100, 2) as percentage
             FROM exam_results er
             JOIN exams e ON er.exam_id = e.id
             JOIN subjects sub ON er.subject_id = sub.id
             JOIN students s ON er.student_id = s.id
             WHERE s.guardian_email = ? AND er.school_id = ?
             ORDER BY sub.name",
            [$this->student['guardian_email'], $this->school['id']]
        )->fetchAll();
        
        $this->assertCount(3, $parentResultView);
        foreach ($parentResultView as $result) {
            $this->assertEquals('Mid Term Examination', $result['exam_name']);
            $this->assertGreaterThanOrEqual(35, $result['marks_obtained']); // Above passing marks
        }
    }
    
    /**
     * Test complete user management workflow
     */
    public function testCompleteUserManagementWorkflow(): void
    {
        // Step 1: Admin creates new teacher
        $newTeacher = $this->createTestUser([
            'username' => 'new.teacher',
            'email' => 'new.teacher@wts.edu',
            'role' => 'teacher',
            'school_id' => $this->school['id']
        ]);
        
        $this->assertGreaterThan(0, $newTeacher['id']);
        
        // Step 2: Verify teacher can access school data
        $teacherAccessibleStudents = $this->db->query(
            "SELECT * FROM students WHERE school_id = ?",
            [$newTeacher['school_id']]
        )->fetchAll();
        
        $this->assertCount(1, $teacherAccessibleStudents);
        $this->assertEquals($this->school['id'], $teacherAccessibleStudents[0]['school_id']);
        
        // Step 3: Admin updates user permissions (simulate role change)
        $this->db->update('users', ['role' => 'admin'], ['id' => $newTeacher['id']]);
        
        $updatedUser = $this->db->query(
            "SELECT * FROM users WHERE id = ?",
            [$newTeacher['id']]
        )->fetch();
        
        $this->assertEquals('admin', $updatedUser['role']);
        
        // Step 4: Admin deactivates user
        $this->db->update('users', ['is_active' => false], ['id' => $newTeacher['id']]);
        
        $deactivatedUser = $this->db->query(
            "SELECT * FROM users WHERE id = ?",
            [$newTeacher['id']]
        )->fetch();
        
        $this->assertFalse((bool)$deactivatedUser['is_active']);
        
        // Step 5: Verify deactivated user cannot access system (simulation)
        $activeUsers = $this->db->query(
            "SELECT * FROM users WHERE school_id = ? AND is_active = true",
            [$this->school['id']]
        )->fetchAll();
        
        // Should not include the deactivated user
        $activeUserIds = array_column($activeUsers, 'id');
        $this->assertNotContains($newTeacher['id'], $activeUserIds);
    }
    
    /**
     * Test complete data export workflow
     */
    public function testCompleteDataExportWorkflow(): void
    {
        // Step 1: Create additional test data
        $additionalStudent = $this->createTestStudent([
            'admission_number' => 'WTS001-003',
            'first_name' => 'Bob',
            'last_name' => 'Johnson',
            'class_id' => $this->class,
            'school_id' => $this->school['id']
        ]);
        
        // Create attendance for both students
        $attendanceDate = date('Y-m-d');
        $students = [$this->student['id'], $additionalStudent['id']];
        
        foreach ($students as $studentId) {
            $this->db->insert('attendance', [
                'student_id' => $studentId,
                'attendance_date' => $attendanceDate,
                'status' => 'present',
                'marked_by' => $this->teacher['id'],
                'school_id' => $this->school['id']
            ]);
        }
        
        // Step 2: Export student data
        $studentExport = $this->db->query(
            "SELECT 
                admission_number,
                first_name,
                last_name,
                date_of_birth,
                gender,
                guardian_name,
                guardian_phone,
                guardian_email,
                admission_date,
                status
             FROM students 
             WHERE school_id = ?
             ORDER BY admission_number",
            [$this->school['id']]
        )->fetchAll();
        
        $this->assertCount(2, $studentExport);
        
        // Convert to CSV format
        $csvHeaders = array_keys($studentExport[0]);
        $csvData = [$csvHeaders];
        
        foreach ($studentExport as $row) {
            $csvData[] = array_values($row);
        }
        
        $this->assertCount(3, $csvData); // Headers + 2 data rows
        $this->assertEquals('admission_number', $csvData[0][0]);
        $this->assertEquals('WTS001-001', $csvData[1][0]);
        $this->assertEquals('WTS001-003', $csvData[2][0]);
        
        // Step 3: Export attendance data
        $attendanceExport = $this->db->query(
            "SELECT 
                s.admission_number,
                s.first_name,
                s.last_name,
                a.attendance_date,
                a.status,
                u.username as marked_by
             FROM attendance a
             JOIN students s ON a.student_id = s.id
             JOIN users u ON a.marked_by = u.id
             WHERE a.school_id = ?
             ORDER BY s.admission_number, a.attendance_date",
            [$this->school['id']]
        )->fetchAll();
        
        $this->assertCount(2, $attendanceExport);
        
        foreach ($attendanceExport as $record) {
            $this->assertEquals('present', $record['status']);
            $this->assertEquals($attendanceDate, $record['attendance_date']);
            $this->assertEquals('teacher', $record['marked_by']);
        }
        
        // Step 4: Generate comprehensive school report
        $schoolReport = [
            'school_info' => $this->db->query(
                "SELECT name, code, email, phone FROM schools WHERE id = ?",
                [$this->school['id']]
            )->fetch(),
            'statistics' => $this->db->query(
                "SELECT 
                    (SELECT COUNT(*) FROM users WHERE school_id = ? AND role = 'admin') as admin_count,
                    (SELECT COUNT(*) FROM users WHERE school_id = ? AND role = 'teacher') as teacher_count,
                    (SELECT COUNT(*) FROM users WHERE school_id = ? AND role = 'parent') as parent_count,
                    (SELECT COUNT(*) FROM students WHERE school_id = ?) as student_count,
                    (SELECT COUNT(*) FROM classes WHERE school_id = ?) as class_count",
                [$this->school['id'], $this->school['id'], $this->school['id'], $this->school['id'], $this->school['id']]
            )->fetch(),
            'recent_activity' => $this->db->query(
                "SELECT 
                    'attendance' as activity_type,
                    COUNT(*) as count,
                    MAX(attendance_date) as last_date
                 FROM attendance 
                 WHERE school_id = ?
                 UNION ALL
                 SELECT 
                    'students' as activity_type,
                    COUNT(*) as count,
                    MAX(created_at) as last_date
                 FROM students 
                 WHERE school_id = ?",
                [$this->school['id'], $this->school['id']]
            )->fetchAll()
        ];
        
        $this->assertEquals('Workflow Test School', $schoolReport['school_info']['name']);
        $this->assertEquals(1, $schoolReport['statistics']['admin_count']);
        $this->assertEquals(1, $schoolReport['statistics']['teacher_count']);
        $this->assertEquals(1, $schoolReport['statistics']['parent_count']);
        $this->assertEquals(2, $schoolReport['statistics']['student_count']);
        $this->assertEquals(1, $schoolReport['statistics']['class_count']);
        
        $this->assertCount(2, $schoolReport['recent_activity']);
    }
    
    /**
     * Helper method to create fee management tables
     */
    private function createFeeManagementTables(): void
    {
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
    }
    
    /**
     * Helper method to create examination tables
     */
    private function createExaminationTables(): void
    {
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS exams (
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
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            )
        ");
        
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS subjects (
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
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            )
        ");
        
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS exam_results (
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
                FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            )
        ");
    }
    
    /**
     * Helper method to calculate grade
     */
    private function calculateGrade(float $marks): string
    {
        if ($marks >= 90) return 'A+';
        if ($marks >= 80) return 'A';
        if ($marks >= 70) return 'B+';
        if ($marks >= 60) return 'B';
        if ($marks >= 50) return 'C+';
        if ($marks >= 35) return 'C';
        return 'F';
    }
}