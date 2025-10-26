<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Models\School;

/**
 * Attendance Model Tests
 * Tests attendance marking, bulk operations, and analytics functionality
 */
class AttendanceModelTest extends TestCase
{
    private $testSchool;
    private $testUser;
    private $testStudent;
    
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
            'school_id' => $this->testSchool['id']
        ]);
    }

    /**
     * Test marking attendance for a student
     */
    public function testMarkAttendance(): void
    {
        $date = date('Y-m-d');
        
        $attendance = Attendance::markAttendance(
            $this->testStudent['id'],
            $date,
            'present',
            $this->testUser['id'],
            'On time'
        );
        
        $this->assertInstanceOf(Attendance::class, $attendance);
        $this->assertEquals($this->testStudent['id'], $attendance->student_id);
        $this->assertEquals($date, $attendance->attendance_date);
        $this->assertEquals('present', $attendance->status);
        $this->assertEquals('On time', $attendance->remarks);
        $this->assertEquals($this->testUser['id'], $attendance->marked_by);
        $this->assertEquals($this->testSchool['id'], $attendance->school_id);
    }

    /**
     * Test updating existing attendance record
     */
    public function testUpdateExistingAttendance(): void
    {
        $date = date('Y-m-d');
        
        // Mark initial attendance
        $attendance1 = Attendance::markAttendance(
            $this->testStudent['id'],
            $date,
            'present',
            $this->testUser['id']
        );
        
        // Update attendance for same date
        $attendance2 = Attendance::markAttendance(
            $this->testStudent['id'],
            $date,
            'absent',
            $this->testUser['id'],
            'Sick leave'
        );
        
        // Should be same record, updated
        $this->assertEquals($attendance1->id, $attendance2->id);
        $this->assertEquals('absent', $attendance2->status);
        $this->assertEquals('Sick leave', $attendance2->remarks);
    }

    /**
     * Test bulk attendance marking
     */
    public function testBulkMarkAttendance(): void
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
        
        $date = date('Y-m-d');
        $attendanceData = [
            [
                'student_id' => $this->testStudent['id'],
                'date' => $date,
                'status' => 'present',
                'remarks' => 'On time'
            ],
            [
                'student_id' => $student2['id'],
                'date' => $date,
                'status' => 'absent',
                'remarks' => 'Sick'
            ],
            [
                'student_id' => $student3['id'],
                'date' => $date,
                'status' => 'late',
                'remarks' => 'Traffic'
            ]
        ];
        
        $results = Attendance::bulkMarkAttendance($attendanceData, $this->testUser['id']);
        
        $this->assertCount(3, $results);
        
        // Check all were successful
        foreach ($results as $result) {
            $this->assertTrue($result['success']);
            $this->assertArrayHasKey('attendance', $result);
        }
        
        // Verify records were created
        $attendance1 = Attendance::where('student_id', $this->testStudent['id'])
                                ->where('attendance_date', $date)
                                ->first();
        $this->assertEquals('present', $attendance1->status);
        
        $attendance2 = Attendance::where('student_id', $student2['id'])
                                ->where('attendance_date', $date)
                                ->first();
        $this->assertEquals('absent', $attendance2->status);
    }

    /**
     * Test bulk attendance with invalid data
     */
    public function testBulkMarkAttendanceWithErrors(): void
    {
        $date = date('Y-m-d');
        $attendanceData = [
            [
                'student_id' => $this->testStudent['id'],
                'date' => $date,
                'status' => 'present'
            ],
            [
                'student_id' => 99999, // Invalid student ID
                'date' => $date,
                'status' => 'absent'
            ]
        ];
        
        $results = Attendance::bulkMarkAttendance($attendanceData, $this->testUser['id']);
        
        $this->assertCount(2, $results);
        $this->assertTrue($results[0]['success']);
        $this->assertFalse($results[1]['success']);
        $this->assertArrayHasKey('error', $results[1]);
    }

    /**
     * Test getting attendance for period
     */
    public function testGetAttendanceForPeriod(): void
    {
        $startDate = '2024-01-01';
        $endDate = '2024-01-05';
        
        // Create attendance records
        for ($i = 1; $i <= 5; $i++) {
            $date = "2024-01-0{$i}";
            Attendance::markAttendance(
                $this->testStudent['id'],
                $date,
                $i % 2 === 0 ? 'absent' : 'present',
                $this->testUser['id']
            );
        }
        
        $records = Attendance::getAttendanceForPeriod(
            $this->testStudent['id'],
            $startDate,
            $endDate
        );
        
        $this->assertCount(5, $records);
        $this->assertEquals('2024-01-01', $records[0]->attendance_date);
        $this->assertEquals('2024-01-05', $records[4]->attendance_date);
    }

    /**
     * Test attendance statistics calculation
     */
    public function testGetAttendanceStats(): void
    {
        $month = '2024-01';
        
        // Create attendance records for the month
        $dates = ['2024-01-01', '2024-01-02', '2024-01-03', '2024-01-04', '2024-01-05'];
        $statuses = ['present', 'present', 'absent', 'leave', 'late'];
        
        foreach ($dates as $index => $date) {
            Attendance::markAttendance(
                $this->testStudent['id'],
                $date,
                $statuses[$index],
                $this->testUser['id']
            );
        }
        
        $stats = Attendance::getAttendanceStats($this->testStudent['id'], $month);
        
        $this->assertEquals(5, $stats['total_days']);
        $this->assertEquals(2, $stats['present']);
        $this->assertEquals(1, $stats['absent']);
        $this->assertEquals(1, $stats['leave']);
        $this->assertEquals(1, $stats['late']);
        $this->assertEquals(40.0, $stats['percentage']); // 2/5 * 100
    }

    /**
     * Test attendance statistics with no records
     */
    public function testGetAttendanceStatsEmpty(): void
    {
        $stats = Attendance::getAttendanceStats(99999, '2024-01');
        
        $this->assertEquals(0, $stats['total_days']);
        $this->assertEquals(0, $stats['present']);
        $this->assertEquals(0, $stats['absent']);
        $this->assertEquals(0, $stats['leave']);
        $this->assertEquals(0, $stats['late']);
        $this->assertEquals(0, $stats['percentage']);
    }

    /**
     * Test getting class attendance for a date
     */
    public function testGetClassAttendance(): void
    {
        // Create additional students in same class
        $student2 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'class_id' => 1,
            'admission_number' => 'CLASS002'
        ]);
        
        $date = date('Y-m-d');
        
        // Mark attendance for one student only
        Attendance::markAttendance(
            $this->testStudent['id'],
            $date,
            'present',
            $this->testUser['id']
        );
        
        $classAttendance = Attendance::getClassAttendance(1, $date);
        
        $this->assertCount(2, $classAttendance);
        
        // Find the records
        $student1Record = null;
        $student2Record = null;
        
        foreach ($classAttendance as $record) {
            if ($record['student']->id == $this->testStudent['id']) {
                $student1Record = $record;
            } elseif ($record['student']->id == $student2['id']) {
                $student2Record = $record;
            }
        }
        
        $this->assertNotNull($student1Record);
        $this->assertNotNull($student2Record);
        $this->assertEquals('present', $student1Record['status']);
        $this->assertEquals('not_marked', $student2Record['status']);
    }

    /**
     * Test daily register generation
     */
    public function testGetDailyRegister(): void
    {
        $date = date('Y-m-d');
        
        // Mark attendance
        Attendance::markAttendance(
            $this->testStudent['id'],
            $date,
            'present',
            $this->testUser['id'],
            'On time'
        );
        
        $register = Attendance::getDailyRegister(1, $date);
        
        $this->assertNotEmpty($register);
        
        $studentRecord = $register[0];
        $this->assertEquals($this->testStudent['id'], $studentRecord['student']->id);
        $this->assertEquals('present', $studentRecord['status']);
        $this->assertEquals('On time', $studentRecord['remarks']);
        $this->assertEquals('success', $studentRecord['color_code']);
    }

    /**
     * Test status color code mapping
     */
    public function testGetStatusColorCode(): void
    {
        $this->assertEquals('success', Attendance::getStatusColorCode('present'));
        $this->assertEquals('danger', Attendance::getStatusColorCode('absent'));
        $this->assertEquals('warning', Attendance::getStatusColorCode('leave'));
        $this->assertEquals('info', Attendance::getStatusColorCode('late'));
        $this->assertEquals('secondary', Attendance::getStatusColorCode('not_marked'));
        $this->assertEquals('secondary', Attendance::getStatusColorCode('invalid_status'));
    }

    /**
     * Test attendance summary for dashboard
     */
    public function testGetAttendanceSummary(): void
    {
        // Create additional students
        $student2 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'SUMM002'
        ]);
        $student3 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'SUMM003'
        ]);
        
        $date = date('Y-m-d');
        
        // Mark attendance for some students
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
        $this->assertEquals(33.33, $summary['attendance_percentage']); // 1/3 * 100
    }

    /**
     * Test attendance trends generation
     */
    public function testGetAttendanceTrends(): void
    {
        $startDate = '2024-01-01';
        $endDate = '2024-01-03';
        
        // Create attendance data
        Attendance::markAttendance($this->testStudent['id'], '2024-01-01', 'present', $this->testUser['id']);
        Attendance::markAttendance($this->testStudent['id'], '2024-01-02', 'absent', $this->testUser['id']);
        Attendance::markAttendance($this->testStudent['id'], '2024-01-03', 'present', $this->testUser['id']);
        
        $trends = Attendance::getAttendanceTrends($this->testSchool['id'], $startDate, $endDate);
        
        $this->assertCount(3, $trends);
        
        // Check first day
        $day1 = $trends[0];
        $this->assertEquals('2024-01-01', $day1['date']);
        $this->assertEquals(1, $day1['present']);
        $this->assertEquals(0, $day1['absent']);
        $this->assertEquals(1, $day1['total']);
        $this->assertEquals(100.0, $day1['percentage']);
        
        // Check second day
        $day2 = $trends[1];
        $this->assertEquals('2024-01-02', $day2['date']);
        $this->assertEquals(0, $day2['present']);
        $this->assertEquals(1, $day2['absent']);
        $this->assertEquals(1, $day2['total']);
        $this->assertEquals(0.0, $day2['percentage']);
    }

    /**
     * Test status distribution analytics
     */
    public function testGetStatusDistribution(): void
    {
        $startDate = '2024-01-01';
        $endDate = '2024-01-05';
        
        // Create varied attendance data
        $statuses = ['present', 'present', 'absent', 'leave', 'late'];
        foreach ($statuses as $index => $status) {
            $date = '2024-01-0' . ($index + 1);
            Attendance::markAttendance($this->testStudent['id'], $date, $status, $this->testUser['id']);
        }
        
        $distribution = Attendance::getStatusDistribution($this->testSchool['id'], $startDate, $endDate);
        
        $this->assertEquals(2, $distribution['present']['count']);
        $this->assertEquals(40.0, $distribution['present']['percentage']);
        $this->assertEquals(1, $distribution['absent']['count']);
        $this->assertEquals(20.0, $distribution['absent']['percentage']);
        $this->assertEquals(1, $distribution['leave']['count']);
        $this->assertEquals(20.0, $distribution['leave']['percentage']);
        $this->assertEquals(1, $distribution['late']['count']);
        $this->assertEquals(20.0, $distribution['late']['percentage']);
    }

    /**
     * Test student attendance summary
     */
    public function testGetStudentAttendanceSummary(): void
    {
        // Create additional student
        $student2 = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'STUD002',
            'first_name' => 'Jane',
            'last_name' => 'Smith'
        ]);
        
        $startDate = '2024-01-01';
        $endDate = '2024-01-03';
        
        // Create attendance for both students
        Attendance::markAttendance($this->testStudent['id'], '2024-01-01', 'present', $this->testUser['id']);
        Attendance::markAttendance($this->testStudent['id'], '2024-01-02', 'absent', $this->testUser['id']);
        Attendance::markAttendance($this->testStudent['id'], '2024-01-03', 'present', $this->testUser['id']);
        
        Attendance::markAttendance($student2['id'], '2024-01-01', 'present', $this->testUser['id']);
        Attendance::markAttendance($student2['id'], '2024-01-02', 'present', $this->testUser['id']);
        Attendance::markAttendance($student2['id'], '2024-01-03', 'leave', $this->testUser['id']);
        
        $summary = Attendance::getStudentAttendanceSummary($this->testSchool['id'], $startDate, $endDate);
        
        $this->assertCount(2, $summary);
        
        // Find student records
        $student1Summary = null;
        $student2Summary = null;
        
        foreach ($summary as $record) {
            if ($record['student_id'] == $this->testStudent['id']) {
                $student1Summary = $record;
            } elseif ($record['student_id'] == $student2['id']) {
                $student2Summary = $record;
            }
        }
        
        $this->assertNotNull($student1Summary);
        $this->assertNotNull($student2Summary);
        
        // Check student 1 stats
        $this->assertEquals(3, $student1Summary['total_days']);
        $this->assertEquals(2, $student1Summary['present']);
        $this->assertEquals(1, $student1Summary['absent']);
        $this->assertEquals(66.67, $student1Summary['attendance_percentage']);
        
        // Check student 2 stats
        $this->assertEquals(3, $student2Summary['total_days']);
        $this->assertEquals(2, $student2Summary['present']);
        $this->assertEquals(1, $student2Summary['leave']);
        $this->assertEquals(66.67, $student2Summary['attendance_percentage']);
    }

    /**
     * Test low attendance students identification
     */
    public function testGetLowAttendanceStudents(): void
    {
        // Create student with low attendance
        $lowStudent = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'LOW001',
            'first_name' => 'Low',
            'last_name' => 'Attendance'
        ]);
        
        $startDate = '2024-01-01';
        $endDate = '2024-01-10';
        
        // Create low attendance pattern (30% attendance)
        for ($i = 1; $i <= 10; $i++) {
            $date = '2024-01-' . str_pad($i, 2, '0', STR_PAD_LEFT);
            $status = $i <= 3 ? 'present' : 'absent';
            Attendance::markAttendance($lowStudent['id'], $date, $status, $this->testUser['id']);
        }
        
        // Create good attendance for original student (80% attendance)
        for ($i = 1; $i <= 10; $i++) {
            $date = '2024-01-' . str_pad($i, 2, '0', STR_PAD_LEFT);
            $status = $i <= 8 ? 'present' : 'absent';
            Attendance::markAttendance($this->testStudent['id'], $date, $status, $this->testUser['id']);
        }
        
        $lowAttendanceStudents = Attendance::getLowAttendanceStudents(
            $this->testSchool['id'],
            $startDate,
            $endDate,
            null,
            75 // 75% threshold
        );
        
        $this->assertCount(1, $lowAttendanceStudents);
        $this->assertEquals($lowStudent['id'], $lowAttendanceStudents[0]['student_id']);
        $this->assertEquals(30.0, $lowAttendanceStudents[0]['attendance_percentage']);
    }

    /**
     * Test perfect attendance students identification
     */
    public function testGetPerfectAttendanceStudents(): void
    {
        // Create student with perfect attendance
        $perfectStudent = $this->createTestStudent([
            'school_id' => $this->testSchool['id'],
            'admission_number' => 'PERF001',
            'first_name' => 'Perfect',
            'last_name' => 'Student'
        ]);
        
        $startDate = '2024-01-01';
        $endDate = '2024-01-05';
        
        // Create perfect attendance
        for ($i = 1; $i <= 5; $i++) {
            $date = '2024-01-0' . $i;
            Attendance::markAttendance($perfectStudent['id'], $date, 'present', $this->testUser['id']);
        }
        
        // Create imperfect attendance for original student
        for ($i = 1; $i <= 5; $i++) {
            $date = '2024-01-0' . $i;
            $status = $i <= 4 ? 'present' : 'absent';
            Attendance::markAttendance($this->testStudent['id'], $date, $status, $this->testUser['id']);
        }
        
        $perfectStudents = Attendance::getPerfectAttendanceStudents(
            $this->testSchool['id'],
            $startDate,
            $endDate
        );
        
        $this->assertCount(1, $perfectStudents);
        $this->assertEquals($perfectStudent['id'], $perfectStudents[0]['student_id']);
        $this->assertEquals(100.0, $perfectStudents[0]['attendance_percentage']);
    }

    /**
     * Test attendance validation
     */
    public function testAttendanceValidation(): void
    {
        $attendance = new Attendance();
        
        // Test with empty data
        $errors = $attendance->validate();
        $this->assertNotEmpty($errors);
        $this->assertArrayHasKey('attendance_type', $errors);
        $this->assertArrayHasKey('attendance_date', $errors);
        $this->assertArrayHasKey('status', $errors);
        $this->assertArrayHasKey('marked_by', $errors);
        $this->assertArrayHasKey('school_id', $errors);
        
        // Test with valid data
        $attendance->fill([
            'attendance_type' => 'student',
            'student_id' => $this->testStudent['id'],
            'attendance_date' => date('Y-m-d'),
            'status' => 'present',
            'marked_by' => $this->testUser['id'],
            'school_id' => $this->testSchool['id']
        ]);
        
        $errors = $attendance->validate();
        $this->assertEmpty($errors);
        
        // Test with invalid status
        $attendance->status = 'invalid_status';
        $errors = $attendance->validate();
        $this->assertArrayHasKey('status', $errors);
        
        // Test with invalid attendance type
        $attendance->status = 'present';
        $attendance->attendance_type = 'invalid_type';
        $errors = $attendance->validate();
        $this->assertArrayHasKey('attendance_type', $errors);
    }

    /**
     * Test report data generation
     */
    public function testGetReportData(): void
    {
        $startDate = '2024-01-01';
        $endDate = '2024-01-03';
        
        // Create attendance records
        for ($i = 1; $i <= 3; $i++) {
            $date = '2024-01-0' . $i;
            $status = $i === 2 ? 'absent' : 'present';
            Attendance::markAttendance($this->testStudent['id'], $date, $status, $this->testUser['id'], "Day {$i} remarks");
        }
        
        $reportData = Attendance::getReportData($this->testSchool['id'], $startDate, $endDate);
        
        $this->assertCount(3, $reportData);
        
        $firstRecord = $reportData[0];
        $this->assertEquals('2024-01-01', $firstRecord->attendance_date);
        $this->assertEquals($this->testStudent['admission_number'], $firstRecord->admission_number);
        $this->assertEquals($this->testStudent['first_name'] . ' ' . $this->testStudent['last_name'], $firstRecord->student_name);
        $this->assertEquals('present', $firstRecord->status);
        $this->assertEquals('Day 1 remarks', $firstRecord->remarks);
        $this->assertEquals($this->testUser['username'], $firstRecord->marked_by_name);
    }
}