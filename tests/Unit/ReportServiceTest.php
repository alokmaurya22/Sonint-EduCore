<?php

use PHPUnit\Framework\TestCase;
use App\Services\ReportService;

class ReportServiceTest extends TestCase
{
    private ReportService $reportService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reportService = new ReportService();
    }

    public function testGenerateAttendanceReport()
    {
        $schoolId = 1;
        $filters = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-01-31',
            'class_id' => null,
            'student_id' => null
        ];

        $result = $this->reportService->generateAttendanceReport($schoolId, $filters);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('title', $result);
        $this->assertArrayHasKey('period', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('records', $result);
        $this->assertArrayHasKey('generated_at', $result);

        $this->assertEquals('Attendance Report', $result['title']);
        $this->assertEquals('2024-01-01 to 2024-01-31', $result['period']);

        // Check summary structure
        $summary = $result['summary'];
        $this->assertArrayHasKey('total_records', $summary);
        $this->assertArrayHasKey('present_count', $summary);
        $this->assertArrayHasKey('absent_count', $summary);
        $this->assertArrayHasKey('late_count', $summary);
        $this->assertArrayHasKey('attendance_percentage', $summary);

        $this->assertIsNumeric($summary['attendance_percentage']);
        $this->assertGreaterThanOrEqual(0, $summary['attendance_percentage']);
        $this->assertLessThanOrEqual(100, $summary['attendance_percentage']);
    }

    public function testGenerateFeeCollectionReport()
    {
        $schoolId = 1;
        $filters = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-01-31',
            'fee_type' => null,
            'status' => null
        ];

        $result = $this->reportService->generateFeeCollectionReport($schoolId, $filters);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('title', $result);
        $this->assertArrayHasKey('period', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('fee_records', $result);
        $this->assertArrayHasKey('transactions', $result);
        $this->assertArrayHasKey('generated_at', $result);

        $this->assertEquals('Fee Collection Report', $result['title']);

        // Check summary structure
        $summary = $result['summary'];
        $this->assertArrayHasKey('total_amount', $summary);
        $this->assertArrayHasKey('collected_amount', $summary);
        $this->assertArrayHasKey('pending_amount', $summary);
        $this->assertArrayHasKey('overdue_amount', $summary);
        $this->assertArrayHasKey('collection_percentage', $summary);

        $this->assertIsNumeric($summary['collection_percentage']);
        $this->assertGreaterThanOrEqual(0, $summary['collection_percentage']);
        $this->assertLessThanOrEqual(100, $summary['collection_percentage']);
    }

    public function testGenerateExamPerformanceReport()
    {
        $schoolId = 1;
        $filters = [
            'exam_id' => null,
            'class_id' => null,
            'subject' => null
        ];

        $result = $this->reportService->generateExamPerformanceReport($schoolId, $filters);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('title', $result);
        $this->assertArrayHasKey('filters', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('results', $result);
        $this->assertArrayHasKey('generated_at', $result);

        $this->assertEquals('Exam Performance Report', $result['title']);

        // Check summary structure
        $summary = $result['summary'];
        $this->assertArrayHasKey('total_students', $summary);
        $this->assertArrayHasKey('average_percentage', $summary);
        $this->assertArrayHasKey('pass_count', $summary);
        $this->assertArrayHasKey('fail_count', $summary);
        $this->assertArrayHasKey('pass_percentage', $summary);
        $this->assertArrayHasKey('grade_distribution', $summary);

        // Check grade distribution
        $gradeDistribution = $summary['grade_distribution'];
        $expectedGrades = ['A+', 'A', 'B+', 'B', 'C', 'D', 'F'];
        foreach ($expectedGrades as $grade) {
            $this->assertArrayHasKey($grade, $gradeDistribution);
            $this->assertIsNumeric($gradeDistribution[$grade]);
        }
    }

    public function testGenerateStudentProfileReport()
    {
        $schoolId = 1;
        $filters = [
            'class_id' => null,
            'status' => 'active'
        ];

        $result = $this->reportService->generateStudentProfileReport($schoolId, $filters);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('title', $result);
        $this->assertArrayHasKey('filters', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('students', $result);
        $this->assertArrayHasKey('generated_at', $result);

        $this->assertEquals('Student Profile Report', $result['title']);

        // Check summary structure
        $summary = $result['summary'];
        $this->assertArrayHasKey('total_students', $summary);
        $this->assertArrayHasKey('gender_distribution', $summary);
        $this->assertArrayHasKey('class_distribution', $summary);

        // Check gender distribution
        $genderDistribution = $summary['gender_distribution'];
        $this->assertArrayHasKey('male', $genderDistribution);
        $this->assertArrayHasKey('female', $genderDistribution);
        $this->assertArrayHasKey('other', $genderDistribution);
    }

    public function testGenerateLibraryReport()
    {
        $schoolId = 1;
        $filters = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-01-31'
        ];

        $result = $this->reportService->generateLibraryReport($schoolId, $filters);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('title', $result);
        $this->assertArrayHasKey('period', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('book_issues', $result);
        $this->assertArrayHasKey('generated_at', $result);

        $this->assertEquals('Library Report', $result['title']);

        // Check summary structure
        $summary = $result['summary'];
        $this->assertArrayHasKey('total_books', $summary);
        $this->assertArrayHasKey('issued_books', $summary);
        $this->assertArrayHasKey('available_books', $summary);
        $this->assertArrayHasKey('overdue_books', $summary);
        $this->assertArrayHasKey('total_issues', $summary);
    }

    public function testExportToPdf()
    {
        $reportData = [
            'title' => 'Test Report',
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => [
                'total_records' => 100,
                'test_metric' => 85.5
            ]
        ];

        $result = $this->reportService->exportToPdf($reportData, 'test_report.pdf');

        $this->assertIsString($result);
        $this->assertStringContainsString('Test Report', $result);
        $this->assertStringContainsString('<!DOCTYPE html>', $result);
    }

    public function testGetAvailableReportTypes()
    {
        $result = $this->reportService->getAvailableReportTypes();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('attendance', $result);
        $this->assertArrayHasKey('fee_collection', $result);
        $this->assertArrayHasKey('exam_performance', $result);
        $this->assertArrayHasKey('student_profile', $result);
        $this->assertArrayHasKey('library', $result);

        $this->assertEquals('Attendance Report', $result['attendance']);
        $this->assertEquals('Fee Collection Report', $result['fee_collection']);
        $this->assertEquals('Exam Performance Report', $result['exam_performance']);
        $this->assertEquals('Student Profile Report', $result['student_profile']);
        $this->assertEquals('Library Report', $result['library']);
    }

    public function testScheduleReport()
    {
        $schoolId = 1;
        $reportType = 'attendance';
        $filters = ['start_date' => '2024-01-01', 'end_date' => '2024-01-31'];
        $frequency = 'monthly';
        $email = 'admin@school.com';

        $result = $this->reportService->scheduleReport($schoolId, $reportType, $filters, $frequency, $email);

        $this->assertIsBool($result);
        $this->assertTrue($result); // Currently returns true as placeholder
    }

    public function testCalculateGradeMethod()
    {
        // Use reflection to test private method
        $reflection = new ReflectionClass($this->reportService);
        $method = $reflection->getMethod('calculateGrade');
        $method->setAccessible(true);

        $this->assertEquals('A+', $method->invoke($this->reportService, 95));
        $this->assertEquals('A', $method->invoke($this->reportService, 85));
        $this->assertEquals('B+', $method->invoke($this->reportService, 75));
        $this->assertEquals('B', $method->invoke($this->reportService, 65));
        $this->assertEquals('C', $method->invoke($this->reportService, 55));
        $this->assertEquals('D', $method->invoke($this->reportService, 45));
        $this->assertEquals('F', $method->invoke($this->reportService, 35));
    }
}