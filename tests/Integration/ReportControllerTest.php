<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\ReportController;
use App\Core\Auth;
use App\Core\Container;
use App\Models\User;

class ReportControllerTest extends TestCase
{
    private ReportController $controller;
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
        $this->controller = new ReportController();
    }

    public function testIndexShowsReportDashboard()
    {
        ob_start();
        $this->controller->index();
        $output = ob_get_clean();

        $this->assertStringContainsString('Reports Dashboard', $output);
        $this->assertStringContainsString('Generate and export comprehensive school reports', $output);
        $this->assertStringContainsString('Attendance Report', $output);
        $this->assertStringContainsString('Fee Collection Report', $output);
        $this->assertStringContainsString('Exam Performance Report', $output);
    }

    public function testIndexRedirectsWhenNotAuthenticated()
    {
        $this->mockAuth->method('check')->willReturn(false);
        
        $this->expectOutputString('');
        $this->controller->index();
        
        // Should redirect to login
    }

    public function testAttendanceReportShowsForm()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        $this->controller->attendanceReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Generate Attendance Report', $output);
    }

    public function testAttendanceReportGeneratesHtmlReport()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-01-31',
            'format' => 'html'
        ];

        ob_start();
        $this->controller->attendanceReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Attendance Report', $output);
        $this->assertStringContainsString('2024-01-01 to 2024-01-31', $output);
    }

    public function testFeeCollectionReportShowsForm()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        $this->controller->feeCollectionReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Generate Fee Collection Report', $output);
    }

    public function testFeeCollectionReportGeneratesHtmlReport()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-01-31',
            'format' => 'html'
        ];

        ob_start();
        $this->controller->feeCollectionReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Fee Collection Report', $output);
    }

    public function testExamPerformanceReportShowsForm()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        $this->controller->examPerformanceReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Generate Exam Performance Report', $output);
    }

    public function testExamPerformanceReportGeneratesHtmlReport()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'exam_id' => '1',
            'format' => 'html'
        ];

        ob_start();
        $this->controller->examPerformanceReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Exam Performance Report', $output);
    }

    public function testStudentProfileReportShowsForm()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        $this->controller->studentProfileReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Generate Student Profile Report', $output);
    }

    public function testStudentProfileReportGeneratesHtmlReport()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'status' => 'active',
            'format' => 'html'
        ];

        ob_start();
        $this->controller->studentProfileReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Student Profile Report', $output);
    }

    public function testLibraryReportShowsForm()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        $this->controller->libraryReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Generate Library Report', $output);
    }

    public function testLibraryReportGeneratesHtmlReport()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-01-31',
            'format' => 'html'
        ];

        ob_start();
        $this->controller->libraryReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Library Report', $output);
    }

    public function testComprehensiveReportShowsForm()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        $this->controller->comprehensiveReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Generate Comprehensive Report', $output);
    }

    public function testComprehensiveReportGeneratesHtmlReport()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-01-31',
            'format' => 'html'
        ];

        ob_start();
        $this->controller->comprehensiveReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Comprehensive School Report', $output);
    }

    public function testScheduleReportShowsForm()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        $this->controller->scheduleReport();
        $output = ob_get_clean();

        $this->assertStringContainsString('Schedule Reports', $output);
    }

    public function testScheduleReportProcessesRequest()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'report_type' => 'attendance',
            'frequency' => 'monthly',
            'email' => 'admin@school.com',
            'filters' => []
        ];

        ob_start();
        $this->controller->scheduleReport();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('success', $json);
        $this->assertTrue($json['success']);
    }

    public function testQuickExportUnauthorized()
    {
        $this->mockAuth->method('check')->willReturn(false);

        ob_start();
        $this->controller->quickExport();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Unauthorized', $json['error']);
    }

    public function testQuickExportAttendance()
    {
        $_GET['type'] = 'attendance';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->quickExport();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('title', $json);
        $this->assertEquals('Attendance Report', $json['title']);
    }

    public function testQuickExportFees()
    {
        $_GET['type'] = 'fees';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->quickExport();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('title', $json);
        $this->assertEquals('Fee Collection Report', $json['title']);
    }

    public function testQuickExportStudents()
    {
        $_GET['type'] = 'students';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->quickExport();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('title', $json);
        $this->assertEquals('Student Profile Report', $json['title']);
    }

    public function testQuickExportLibrary()
    {
        $_GET['type'] = 'library';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->quickExport();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('title', $json);
        $this->assertEquals('Library Report', $json['title']);
    }

    public function testQuickExportInvalidType()
    {
        $_GET['type'] = 'invalid';
        $_GET['format'] = 'json';

        ob_start();
        $this->controller->quickExport();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Invalid report type', $json['error']);
    }

    protected function tearDown(): void
    {
        // Clean up global variables
        $_SERVER = [];
        $_POST = [];
        $_GET = [];
        parent::tearDown();
    }
}