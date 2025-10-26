<?php

use PHPUnit\Framework\TestCase;
use App\Services\AnalyticsService;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\Transaction;
use App\Models\ExamResult;

class AnalyticsServiceTest extends TestCase
{
    private AnalyticsService $analyticsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyticsService = new AnalyticsService();
    }

    public function testGetAttendanceTrends()
    {
        $schoolId = 1;
        $days = 7;

        $result = $this->analyticsService->getAttendanceTrends($schoolId, $days);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('labels', $result);
        $this->assertArrayHasKey('datasets', $result);
        $this->assertCount($days, $result['labels']);
        $this->assertCount(3, $result['datasets']); // Present, Absent, Late
        
        // Check dataset structure
        foreach ($result['datasets'] as $dataset) {
            $this->assertArrayHasKey('label', $dataset);
            $this->assertArrayHasKey('data', $dataset);
            $this->assertArrayHasKey('backgroundColor', $dataset);
            $this->assertArrayHasKey('borderColor', $dataset);
            $this->assertCount($days, $dataset['data']);
        }
    }

    public function testGetFeeCollectionTrends()
    {
        $schoolId = 1;
        $months = 6;

        $result = $this->analyticsService->getFeeCollectionTrends($schoolId, $months);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('labels', $result);
        $this->assertArrayHasKey('datasets', $result);
        $this->assertCount($months, $result['labels']);
        $this->assertCount(2, $result['datasets']); // Collected, Pending
        
        // Check dataset structure
        foreach ($result['datasets'] as $dataset) {
            $this->assertArrayHasKey('label', $dataset);
            $this->assertArrayHasKey('data', $dataset);
            $this->assertCount($months, $dataset['data']);
        }
    }

    public function testGetStudentStrengthAnalytics()
    {
        $schoolId = 1;

        $result = $this->analyticsService->getStudentStrengthAnalytics($schoolId);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('gender', $result);
        $this->assertArrayHasKey('class_strength', $result);

        // Check gender data structure
        $genderData = $result['gender'];
        $this->assertArrayHasKey('labels', $genderData);
        $this->assertArrayHasKey('datasets', $genderData);
        $this->assertEquals(['Male', 'Female'], $genderData['labels']);

        // Check class strength data structure
        $classData = $result['class_strength'];
        $this->assertArrayHasKey('labels', $classData);
        $this->assertArrayHasKey('datasets', $classData);
    }

    public function testGetExamPerformanceAnalytics()
    {
        $schoolId = 1;
        $examId = null;

        $result = $this->analyticsService->getExamPerformanceAnalytics($schoolId, $examId);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('subject_performance', $result);
        $this->assertArrayHasKey('class_performance', $result);

        // Check subject performance structure
        $subjectPerformance = $result['subject_performance'];
        $this->assertArrayHasKey('labels', $subjectPerformance);
        $this->assertArrayHasKey('datasets', $subjectPerformance);

        // Check class performance structure
        $classPerformance = $result['class_performance'];
        $this->assertArrayHasKey('labels', $classPerformance);
        $this->assertArrayHasKey('datasets', $classPerformance);
    }

    public function testGetStudentAttendanceAnalytics()
    {
        $studentId = 1;
        $months = 3;

        $result = $this->analyticsService->getStudentAttendanceAnalytics($studentId, $months);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('labels', $result);
        $this->assertArrayHasKey('datasets', $result);
        $this->assertCount($months, $result['labels']);
        $this->assertCount(1, $result['datasets']);

        // Check dataset structure
        $dataset = $result['datasets'][0];
        $this->assertArrayHasKey('label', $dataset);
        $this->assertArrayHasKey('data', $dataset);
        $this->assertEquals('Attendance %', $dataset['label']);
        $this->assertCount($months, $dataset['data']);
    }

    public function testGetStudentFeeAnalytics()
    {
        $studentId = 1;
        $months = 6;

        $result = $this->analyticsService->getStudentFeeAnalytics($studentId, $months);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('labels', $result);
        $this->assertArrayHasKey('datasets', $result);
        $this->assertCount($months, $result['labels']);
        $this->assertCount(2, $result['datasets']); // Paid, Pending

        // Check dataset structure
        foreach ($result['datasets'] as $dataset) {
            $this->assertArrayHasKey('label', $dataset);
            $this->assertArrayHasKey('data', $dataset);
            $this->assertCount($months, $dataset['data']);
        }
    }

    public function testGetDashboardAnalytics()
    {
        $schoolId = 1;

        $result = $this->analyticsService->getDashboardAnalytics($schoolId);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('attendance_trends', $result);
        $this->assertArrayHasKey('fee_collection_trends', $result);
        $this->assertArrayHasKey('student_strength', $result);
        $this->assertArrayHasKey('exam_performance', $result);
    }

    public function testGetRealTimeStats()
    {
        $schoolId = 1;

        $result = $this->analyticsService->getRealTimeStats($schoolId);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('today_attendance', $result);
        $this->assertArrayHasKey('this_month_collection', $result);
        $this->assertArrayHasKey('pending_fees', $result);
        $this->assertArrayHasKey('upcoming_exams', $result);

        // Check today_attendance structure
        $todayAttendance = $result['today_attendance'];
        $this->assertArrayHasKey('present', $todayAttendance);
        $this->assertArrayHasKey('absent', $todayAttendance);
        $this->assertArrayHasKey('total_students', $todayAttendance);

        // Check numeric values
        $this->assertIsNumeric($result['this_month_collection']);
        $this->assertIsNumeric($result['pending_fees']);
        $this->assertIsNumeric($result['upcoming_exams']);
    }
}