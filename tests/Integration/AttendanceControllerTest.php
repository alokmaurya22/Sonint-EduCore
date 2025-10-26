<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Controllers\AttendanceController;
use App\Core\Request;
use App\Core\Auth;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Models\SchoolClass;

/**
 * Attendance Controller Integration Tests
 * Tests attendance controller endpoints and CSV upload functionality
 */
class AttendanceControllerTest extends TestCase
{
    private $testSchool;
    private $testUser;
    private $testStudent;
    private $testClass;
    private $controller;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->testSchool = $this->createTestSchool();
        $this->testUser = $this->createTestUser([
            'school_id' => $this->testSchool['id'],
            'role' => 'teacher'
        ]);
        $this->testStudent = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'class_id' => 1
        ]);
        
        // Create test class
        $this->testClass = $this->db->insert('classes', [
            'name' => 'Class 1',
            'grade_level' => 1,
            'school_id' => $this->testSchool['id']
        ]);
        
        $this->controller = new AttendanceController();
        
        // Mock authentication
        $this->mockAuth();
    }
    
    /**
     * Mock authentication for testing
     */
    private function mockAuth(): void
    {
        // Create a simple mock for Auth class
        if (!class_exists('MockAuth')) {
            eval('
                class MockAuth {
                    private static $user;
                    private static $id;
                    
                    public static function setUser($user) {
                        self::$user = $user;
                        self::$id = $user["id"];
                    }
                    
                    public static function user() {
                        return (object) self::$user;
                    }
                    
                    public static function id() {
                        return self::$id;
                    }
                    
                    public static function check() {
                        return self::$user !== null;
                    }
                }
            ');
        }
        
        // Set the authenticated user
        MockAuth::setUser($this->testUser);
        
        // Replace Auth class methods for testing
        Auth::setUser($this->testUser);
    }

    /**
     * Test marking student attendance via API
     */
    public function testMarkStudentAttendance(): void
    {
        $requestData = [
            'student_id' => $this->testStudent['id'],
            'date' => date('Y-m-d'),
            'status' => 'present',
            'remarks' => 'On time'
        ];
        
        $request = $this->createMockRequest('POST', $requestData);
        
        // Mock the controller method call
        $response = $this->callControllerMethod('markStudentAttendance', $request);
        
        // Verify attendance was marked
        $attendance = Attendance::where('student_id', $this->testStudent['id'])
                               ->where('attendance_date', date('Y-m-d'))
                               ->first();
        
        $this->assertNotNull($attendance);
        $this->assertEquals('present', $attendance->status);
        $this->assertEquals('On time', $attendance->remarks);
        $this->assertEquals($this->testUser['id'], $attendance->marked_by);
    }

    /**
     * Test marking attendance with invalid student
     */
    public function testMarkAttendanceInvalidStudent(): void
    {
        $requestData = [
            'student_id' => 99999, // Invalid student ID
            'date' => date('Y-m-d'),
            'status' => 'present'
        ];
        
        $request = $this->createMockRequest('POST', $requestData);
        
        try {
            $this->callControllerMethod('markStudentAttendance', $request);
            $this->fail('Expected exception for invalid student');
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid student', $e->getMessage());
        }
    }

    /**
     * Test bulk attendance marking
     */
    public function testBulkMarkStudentAttendance(): void
    {
        // Create additional test students
        $student2 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'BULK002'
        ]);
        $student3 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'BULK003'
        ]);
        
        $requestData = [
            'date' => date('Y-m-d'),
            'attendance_data' => [
                [
                    'student_id' => $this->testStudent['id'],
                    'status' => 'present',
                    'remarks' => 'On time'
                ],
                [
                    'student_id' => $student2['id'],
                    'status' => 'absent',
                    'remarks' => 'Sick'
                ],
                [
                    'student_id' => $student3['id'],
                    'status' => 'late',
                    'remarks' => 'Traffic'
                ]
            ]
        ];
        
        $request = $this->createMockRequest('POST', $requestData);
        
        $response = $this->callControllerMethod('bulkMarkStudentAttendance', $request);
        
        // Verify all attendance records were created
        $attendance1 = Attendance::where('student_id', $this->testStudent['id'])
                                ->where('attendance_date', date('Y-m-d'))
                                ->first();
        $this->assertEquals('present', $attendance1->status);
        
        $attendance2 = Attendance::where('student_id', $student2['id'])
                                ->where('attendance_date', date('Y-m-d'))
                                ->first();
        $this->assertEquals('absent', $attendance2->status);
        
        $attendance3 = Attendance::where('student_id', $student3['id'])
                                ->where('attendance_date', date('Y-m-d'))
                                ->first();
        $this->assertEquals('late', $attendance3->status);
    }

    /**
     * Test CSV upload functionality
     */
    public function testCsvUpload(): void
    {
        // Create additional test students
        $student2 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'CSV002'
        ]);
        
        // Create temporary CSV file
        $csvContent = "admission_number,status,remarks\n";
        $csvContent .= $this->testStudent['admission_number'] . ",present,On time\n";
        $csvContent .= $student2['admission_number'] . ",absent,Sick leave\n";
        $csvContent .= "INVALID001,present,Should fail\n"; // Invalid admission number
        
        $tempFile = tempnam(sys_get_temp_dir(), 'attendance_test');
        file_put_contents($tempFile, $csvContent);
        
        // Mock file upload
        $_FILES['csv_file'] = [
            'name' => 'attendance.csv',
            'type' => 'text/csv',
            'tmp_name' => $tempFile,
            'error' => UPLOAD_ERR_OK,
            'size' => strlen($csvContent)
        ];
        
        $request = $this->createMockRequest('POST', ['date' => date('Y-m-d')]);
        
        $response = $this->callControllerMethod('uploadCsv', $request);
        
        // Verify successful uploads
        $attendance1 = Attendance::where('student_id', $this->testStudent['id'])
                                ->where('attendance_date', date('Y-m-d'))
                                ->first();
        $this->assertEquals('present', $attendance1->status);
        $this->assertEquals('On time', $attendance1->remarks);
        
        $attendance2 = Attendance::where('student_id', $student2['id'])
                                ->where('attendance_date', date('Y-m-d'))
                                ->first();
        $this->assertEquals('absent', $attendance2->status);
        $this->assertEquals('Sick leave', $attendance2->remarks);
        
        // Clean up
        unlink($tempFile);
        unset($_FILES['csv_file']);
    }

    /**
     * Test CSV upload with invalid file
     */
    public function testCsvUploadInvalidFile(): void
    {
        // Mock invalid file upload
        $_FILES['csv_file'] = [
            'name' => 'test.txt',
            'type' => 'text/plain',
            'tmp_name' => '',
            'error' => UPLOAD_ERR_NO_FILE,
            'size' => 0
        ];
        
        $request = $this->createMockRequest('POST', ['date' => date('Y-m-d')]);
        
        try {
            $this->callControllerMethod('uploadCsv', $request);
            $this->fail('Expected exception for invalid file upload');
        } catch (\Exception $e) {
            $this->assertStringContainsString('No file uploaded', $e->getMessage());
        }
        
        unset($_FILES['csv_file']);
    }

    /**
     * Test CSV upload with malformed CSV
     */
    public function testCsvUploadMalformedCsv(): void
    {
        // Create malformed CSV (missing header)
        $csvContent = $this->testStudent['admission_number'] . ",present,On time\n";
        
        $tempFile = tempnam(sys_get_temp_dir(), 'attendance_test');
        file_put_contents($tempFile, $csvContent);
        
        $_FILES['csv_file'] = [
            'name' => 'attendance.csv',
            'type' => 'text/csv',
            'tmp_name' => $tempFile,
            'error' => UPLOAD_ERR_OK,
            'size' => strlen($csvContent)
        ];
        
        $request = $this->createMockRequest('POST', ['date' => date('Y-m-d')]);
        
        try {
            $this->callControllerMethod('uploadCsv', $request);
            $this->fail('Expected exception for malformed CSV');
        } catch (\Exception $e) {
            $this->assertStringContainsString('Invalid CSV format', $e->getMessage());
        }
        
        // Clean up
        unlink($tempFile);
        unset($_FILES['csv_file']);
    }

    /**
     * Test attendance analytics generation
     */
    public function testGetAnalytics(): void
    {
        // Create attendance data for analytics
        $dates = [
            date('Y-m-d', strtotime('-3 days')),
            date('Y-m-d', strtotime('-2 days')),
            date('Y-m-d', strtotime('-1 day'))
        ];
        
        foreach ($dates as $index => $date) {
            $status = $index === 1 ? 'absent' : 'present';
            Attendance::markAttendance($this->testStudent['id'], $date, $status, $this->testUser['id']);
        }
        
        $request = $this->createMockRequest('GET', [
            'period' => 'week',
            'class_id' => $this->testClass
        ]);
        
        $response = $this->callControllerMethod('getAnalytics', $request);
        
        // Verify analytics structure
        $this->assertArrayHasKey('period', $response);
        $this->assertArrayHasKey('trends', $response);
        $this->assertArrayHasKey('distribution', $response);
        $this->assertArrayHasKey('class_summary', $response);
        
        $this->assertEquals('week', $response['period']);
        $this->assertNotEmpty($response['trends']);
        $this->assertNotEmpty($response['distribution']);
    }

    /**
     * Test monthly report generation
     */
    public function testMonthlyReport(): void
    {
        $month = date('Y-m');
        
        // Create attendance data for the month
        for ($day = 1; $day <= 5; $day++) {
            $date = $month . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
            $status = $day % 2 === 0 ? 'absent' : 'present';
            Attendance::markAttendance($this->testStudent['id'], $date, $status, $this->testUser['id']);
        }
        
        $request = $this->createMockRequest('GET', [
            'month' => $month,
            'class_id' => $this->testClass
        ]);
        
        $response = $this->callControllerMethod('monthlyReport', $request);
        
        // Verify report structure
        $this->assertArrayHasKey('report', $response);
        $this->assertArrayHasKey('month', $response);
        $this->assertArrayHasKey('classId', $response);
        
        $report = $response['report'];
        $this->assertArrayHasKey('students', $report);
        $this->assertArrayHasKey('working_days', $report);
        $this->assertNotEmpty($report['students']);
        
        // Check student data
        $studentData = $report['students'][0];
        $this->assertArrayHasKey('student', $studentData);
        $this->assertArrayHasKey('total_days', $studentData);
        $this->assertArrayHasKey('present', $studentData);
        $this->assertArrayHasKey('absent', $studentData);
        $this->assertArrayHasKey('attendance_percentage', $studentData);
    }

    /**
     * Test detailed analytics
     */
    public function testDetailedAnalytics(): void
    {
        $startDate = date('Y-m-d', strtotime('-7 days'));
        $endDate = date('Y-m-d');
        
        // Create varied attendance data
        for ($i = 0; $i < 7; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $status = $i % 3 === 0 ? 'absent' : 'present';
            Attendance::markAttendance($this->testStudent['id'], $date, $status, $this->testUser['id']);
        }
        
        $request = $this->createMockRequest('GET', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'class_id' => $this->testClass
        ]);
        
        $response = $this->callControllerMethod('detailedAnalytics', $request);
        
        // Verify detailed analytics structure
        $this->assertArrayHasKey('trends', $response);
        $this->assertArrayHasKey('distribution', $response);
        $this->assertArrayHasKey('class_summary', $response);
        $this->assertArrayHasKey('attendance_by_day_of_week', $response);
        $this->assertArrayHasKey('monthly_comparison', $response);
        $this->assertArrayHasKey('student_performance_ranking', $response);
        $this->assertArrayHasKey('low_attendance_students', $response);
        $this->assertArrayHasKey('perfect_attendance_students', $response);
    }

    /**
     * Test export report functionality
     */
    public function testExportReport(): void
    {
        // Create attendance data
        $startDate = date('Y-m-d', strtotime('-3 days'));
        $endDate = date('Y-m-d');
        
        for ($i = 0; $i < 3; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            Attendance::markAttendance($this->testStudent['id'], $date, 'present', $this->testUser['id']);
        }
        
        $request = $this->createMockRequest('GET', [
            'format' => 'csv',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'report_type' => 'detailed'
        ]);
        
        // Capture output
        ob_start();
        
        try {
            $this->callControllerMethod('exportReport', $request);
            $output = ob_get_contents();
            
            // Verify CSV headers are present
            $this->assertStringContainsString('Date', $output);
            $this->assertStringContainsString('Admission Number', $output);
            $this->assertStringContainsString('Student Name', $output);
            $this->assertStringContainsString('Status', $output);
            
            // Verify data is present
            $this->assertStringContainsString($this->testStudent['admission_number'], $output);
            $this->assertStringContainsString('present', $output);
            
        } finally {
            ob_end_clean();
        }
    }

    /**
     * Test validation errors in attendance marking
     */
    public function testAttendanceValidationErrors(): void
    {
        $requestData = [
            'student_id' => 'invalid', // Invalid type
            'date' => 'invalid-date', // Invalid date format
            'status' => 'invalid_status', // Invalid status
            'remarks' => str_repeat('a', 300) // Too long
        ];
        
        $request = $this->createMockRequest('POST', $requestData);
        
        try {
            $this->callControllerMethod('markStudentAttendance', $request);
            $this->fail('Expected validation exception');
        } catch (\Exception $e) {
            $this->assertStringContainsString('validation', strtolower($e->getMessage()));
        }
    }

    /**
     * Test unauthorized access
     */
    public function testUnauthorizedAccess(): void
    {
        // Clear authentication
        Auth::logout();
        
        $request = $this->createMockRequest('POST', [
            'student_id' => $this->testStudent['id'],
            'date' => date('Y-m-d'),
            'status' => 'present'
        ]);
        
        try {
            $this->callControllerMethod('markStudentAttendance', $request);
            $this->fail('Expected authentication exception');
        } catch (\Exception $e) {
            $this->assertStringContainsString('auth', strtolower($e->getMessage()));
        }
    }

    /**
     * Create a mock request object
     */
    private function createMockRequest(string $method, array $data = []): Request
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_POST = $method === 'POST' ? $data : [];
        $_GET = $method === 'GET' ? $data : [];
        
        return new Request();
    }

    /**
     * Call controller method with proper error handling
     */
    private function callControllerMethod(string $method, Request $request)
    {
        try {
            return $this->controller->$method($request);
        } catch (\Exception $e) {
            // Re-throw for test assertions
            throw $e;
        }
    }

    /**
     * Test attendance summary dashboard data
     */
    public function testAttendanceSummaryDashboard(): void
    {
        // Create multiple students for better summary testing
        $student2 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'DASH002'
        ]);
        $student3 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'DASH003'
        ]);
        
        $date = date('Y-m-d');
        
        // Mark varied attendance
        Attendance::markAttendance($this->testStudent['id'], $date, 'present', $this->testUser['id']);
        Attendance::markAttendance($student2['id'], $date, 'absent', $this->testUser['id']);
        // Leave student3 unmarked
        
        $summary = Attendance::getAttendanceSummary($this->testSchool['id'], $date);
        
        $this->assertEquals(3, $summary['total_students']);
        $this->assertEquals(2, $summary['marked']);
        $this->assertEquals(1, $summary['not_marked']);
        $this->assertEquals(1, $summary['present']);
        $this->assertEquals(1, $summary['absent']);
        $this->assertEquals(0, $summary['leave']);
        $this->assertEquals(0, $summary['late']);
        
        // Attendance percentage should be 33.33% (1 present out of 3 total students)
        $this->assertEquals(33.33, $summary['attendance_percentage']);
    }

    /**
     * Test class-wise attendance filtering
     */
    public function testClassWiseAttendanceFiltering(): void
    {
        // Create students in different classes
        $class2Id = $this->db->insert('classes', [
            'name' => 'Class 2',
            'grade_level' => 2,
            'school_id' => $this->testSchool['id']
        ]);
        
        $student2 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'class_id' => $class2Id,
            'admission_number' => 'CLASS2001'
        ]);
        
        $date = date('Y-m-d');
        
        // Mark attendance for both classes
        Attendance::markAttendance($this->testStudent['id'], $date, 'present', $this->testUser['id']);
        Attendance::markAttendance($student2['id'], $date, 'absent', $this->testUser['id']);
        
        // Test class-specific analytics
        $class1Analytics = Attendance::getAttendanceTrends(
            $this->testSchool['id'],
            $date,
            $date,
            1 // Class 1
        );
        
        $class2Analytics = Attendance::getAttendanceTrends(
            $this->testSchool['id'],
            $date,
            $date,
            $class2Id // Class 2
        );
        
        // Verify class 1 has 1 present, 0 absent
        $this->assertEquals(1, $class1Analytics[0]['present']);
        $this->assertEquals(0, $class1Analytics[0]['absent']);
        
        // Verify class 2 has 0 present, 1 absent
        $this->assertEquals(0, $class2Analytics[0]['present']);
        $this->assertEquals(1, $class2Analytics[0]['absent']);
    }
}