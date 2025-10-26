<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\AnalyticsController;
use App\Core\Auth;
use App\Core\Container;
use App\Models\User;

class AnalyticsControllerTest extends TestCase
{
    private AnalyticsController $controller;
    private $mockAuth;
    private $mockUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock user
        $this->mockUser = $this->createMock(User::class);
        $this->mockUser->method('__get')->willReturnMap([
            ['role', 'admin'],
            ['school_id', 1],
            ['username', 'testuser']
        ]);

        // Mock auth
        $this->mockAuth = $this->createMock(Auth::class);
        $this->mockAuth->method('check')->willReturn(true);
        $this->mockAuth->method('user')->willReturn($this->mockUser);

        // Mock container
        $mockContainer = $this->createMock(Container::class);
        $mockContainer->method('get')->with(Auth::class)->willReturn($this->mockAuth);

        // Set up controller
        $this->controller = new AnalyticsController();
    }

    public function testIndexShowsAnalyticsDashboard()
    {
        ob_start();
        $this->controller->index();
        $output = ob_get_clean();

        $this->assertStringContainsString('Analytics Dashboard', $output);
        $this->assertStringContainsString('Comprehensive school performance insights', $output);
        $this->assertStringContainsString('Students Present Today', $output);
        $this->assertStringContainsString('This Month Collection', $output);
        $this->assertStringContainsString('Attendance Trends', $output);
        $this->assertStringContainsString('Fee Collection Trends', $output);
    }

    public function testIndexRedirectsWhenNotAuthenticated()
    {
        $this->mockAuth->method('check')->willReturn(false);
        
        $this->expectOutputString('');
        $this->controller->index();
        
        // Should redirect to login
    }

    public function testAttendanceAnalytics()
    {
        ob_start();
        $this->controller->attendance();
        $output = ob_get_clean();

        $this->assertStringContainsString('Attendance Analytics', $output);
    }

    public function testFeeCollectionAnalytics()
    {
        ob_start();
        $this->controller->feeCollection();
        $output = ob_get_clean();

        $this->assertStringContainsString('Fee Collection Analytics', $output);
    }

    public function testStudentPerformanceAnalytics()
    {
        ob_start();
        $this->controller->studentPerformance();
        $output = ob_get_clean();

        $this->assertStringContainsString('Student Performance Analytics', $output);
    }

    public function testGetAnalyticsDataUnauthorized()
    {
        $this->mockAuth->method('check')->willReturn(false);

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Unauthorized', $json['error']);
    }

    public function testGetAnalyticsDataAttendanceTrends()
    {
        $_GET['type'] = 'attendance_trends';
        $_GET['period'] = 'month';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetAnalyticsDataFeeCollectionTrends()
    {
        $_GET['type'] = 'fee_collection_trends';
        $_GET['period'] = '12months';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetAnalyticsDataStudentStrength()
    {
        $_GET['type'] = 'student_strength';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('gender', $json);
        $this->assertArrayHasKey('class_strength', $json);
    }

    public function testGetAnalyticsDataExamPerformance()
    {
        $_GET['type'] = 'exam_performance';
        $_GET['exam_id'] = '1';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('subject_performance', $json);
        $this->assertArrayHasKey('class_performance', $json);
    }

    public function testGetAnalyticsDataStudentAttendance()
    {
        $_GET['type'] = 'student_attendance';
        $_GET['student_id'] = '1';
        $_GET['period'] = '6months';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetAnalyticsDataStudentAttendanceWithoutStudentId()
    {
        $_GET['type'] = 'student_attendance';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Student ID required', $json['error']);
    }

    public function testGetAnalyticsDataStudentFees()
    {
        $_GET['type'] = 'student_fees';
        $_GET['student_id'] = '1';
        $_GET['period'] = '12months';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetAnalyticsDataStudentFeesWithoutStudentId()
    {
        $_GET['type'] = 'student_fees';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Student ID required', $json['error']);
    }

    public function testGetAnalyticsDataRealTimeStats()
    {
        $_GET['type'] = 'real_time_stats';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('today_attendance', $json);
        $this->assertArrayHasKey('this_month_collection', $json);
        $this->assertArrayHasKey('pending_fees', $json);
        $this->assertArrayHasKey('upcoming_exams', $json);
    }

    public function testGetAnalyticsDataInvalidType()
    {
        $_GET['type'] = 'invalid_type';

        ob_start();
        $this->controller->getAnalyticsData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Invalid analytics type', $json['error']);
    }

    public function testExportDataUnauthorized()
    {
        $this->mockAuth->method('check')->willReturn(false);
        
        $this->expectOutputString('');
        $this->controller->exportData();
        
        // Should redirect to login
    }

    public function testExportDataAttendance()
    {
        $_GET['type'] = 'attendance';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->exportData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testExportDataFees()
    {
        $_GET['type'] = 'fees';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->exportData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testExportDataPerformance()
    {
        $_GET['type'] = 'performance';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->exportData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('subject_performance', $json);
        $this->assertArrayHasKey('class_performance', $json);
    }

    public function testExportDataInvalidType()
    {
        $_GET['type'] = 'invalid';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->exportData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Invalid export type', $json['error']);
    }

    protected function tearDown(): void
    {
        // Clean up $_GET
        $_GET = [];
        parent::tearDown();
    }
}