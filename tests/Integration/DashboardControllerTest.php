<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\DashboardController;
use App\Core\Auth;
use App\Core\Container;
use App\Models\User;

class DashboardControllerTest extends TestCase
{
    private DashboardController $controller;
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
        $this->controller = new DashboardController();
    }

    public function testIndexRedirectsToRoleSpecificDashboard()
    {
        // Test admin role
        $this->mockUser->method('__get')->with('role')->willReturn('admin');
        
        ob_start();
        $this->controller->index();
        $output = ob_get_clean();
        
        // Should render admin dashboard
        $this->assertStringContainsString('Admin Dashboard', $output);
    }

    public function testIndexRedirectsToLoginWhenNotAuthenticated()
    {
        $this->mockAuth->method('check')->willReturn(false);
        
        $this->expectOutputString('');
        $this->controller->index();
        
        // Should redirect to login (headers would be sent in real scenario)
    }

    public function testAdminDashboard()
    {
        $this->mockUser->method('__get')->willReturnMap([
            ['role', 'admin'],
            ['school_id', 1],
            ['username', 'admin']
        ]);

        ob_start();
        $this->controller->adminDashboard();
        $output = ob_get_clean();

        $this->assertStringContainsString('Admin Dashboard', $output);
        $this->assertStringContainsString('Welcome back, admin', $output);
        $this->assertStringContainsString('Total Students', $output);
        $this->assertStringContainsString('Total Collection', $output);
        $this->assertStringContainsString('Today\'s Attendance', $output);
        $this->assertStringContainsString('Library Books', $output);
    }

    public function testTeacherDashboard()
    {
        $this->mockUser->method('__get')->willReturnMap([
            ['role', 'teacher'],
            ['school_id', 1],
            ['username', 'teacher'],
            ['id', 1]
        ]);

        ob_start();
        $this->controller->teacherDashboard();
        $output = ob_get_clean();

        $this->assertStringContainsString('Teacher Dashboard', $output);
        $this->assertStringContainsString('Welcome back, teacher', $output);
        $this->assertStringContainsString('My Students', $output);
        $this->assertStringContainsString('Homework Assignments', $output);
        $this->assertStringContainsString('Upcoming Exams', $output);
    }

    public function testParentDashboard()
    {
        $this->mockUser->method('__get')->willReturnMap([
            ['role', 'parent'],
            ['school_id', 1],
            ['username', 'parent'],
            ['email', 'parent@test.com']
        ]);

        ob_start();
        $this->controller->parentDashboard();
        $output = ob_get_clean();

        $this->assertStringContainsString('Parent Dashboard', $output);
        $this->assertStringContainsString('Welcome back, parent', $output);
    }

    public function testStudentDashboard()
    {
        $mockStudent = [
            'id' => 1,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'admission_number' => 'STU001',
            'class_name' => '10-A',
            'roll_number' => '15',
            'status' => 'active',
            'photo_path' => null
        ];

        $this->mockUser->method('__get')->willReturnMap([
            ['role', 'student'],
            ['school_id', 1],
            ['username', 'student']
        ]);
        $this->mockUser->method('student')->willReturn($mockStudent);

        ob_start();
        $this->controller->studentDashboard();
        $output = ob_get_clean();

        $this->assertStringContainsString('Student Dashboard', $output);
        $this->assertStringContainsString('Welcome back, John Doe', $output);
        $this->assertStringContainsString('STU001', $output);
        $this->assertStringContainsString('My Attendance', $output);
        $this->assertStringContainsString('Pending Fees', $output);
    }

    public function testStudentDashboardWithoutProfile()
    {
        $this->mockUser->method('__get')->willReturnMap([
            ['role', 'student'],
            ['school_id', 1],
            ['username', 'student']
        ]);
        $this->mockUser->method('student')->willReturn(null);

        $this->expectOutputString('');
        $this->controller->studentDashboard();
        
        // Should show error for missing student profile
    }

    public function testGetWidgetDataUnauthorized()
    {
        $this->mockAuth->method('check')->willReturn(false);

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $this->assertStringContainsString('Unauthorized', $output);
    }

    public function testGetWidgetDataAttendanceChart()
    {
        $_GET['widget'] = 'attendance_chart';

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetWidgetDataFeeCollectionChart()
    {
        $_GET['widget'] = 'fee_collection_chart';

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetWidgetDataStudentStrengthChart()
    {
        $_GET['widget'] = 'student_strength_chart';

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetWidgetDataInvalidType()
    {
        $_GET['widget'] = 'invalid_widget';

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Invalid widget type', $json['error']);
    }

    public function testGetWidgetDataStudentAttendanceWithoutStudentId()
    {
        $_GET['widget'] = 'student_attendance_chart';

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertArrayHasKey('error', $json);
        $this->assertEquals('Student ID required', $json['error']);
    }

    public function testGetWidgetDataStudentAttendanceWithStudentId()
    {
        $_GET['widget'] = 'student_attendance_chart';
        $_GET['student_id'] = '1';

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('labels', $json);
        $this->assertArrayHasKey('datasets', $json);
    }

    public function testGetWidgetDataRealTimeStats()
    {
        $_GET['widget'] = 'real_time_stats';

        ob_start();
        $this->controller->getWidgetData();
        $output = ob_get_clean();

        $json = json_decode($output, true);
        $this->assertIsArray($json);
        $this->assertArrayHasKey('today_attendance', $json);
        $this->assertArrayHasKey('this_month_collection', $json);
        $this->assertArrayHasKey('pending_fees', $json);
        $this->assertArrayHasKey('upcoming_exams', $json);
    }

    protected function tearDown(): void
    {
        // Clean up $_GET
        $_GET = [];
        parent::tearDown();
    }
}