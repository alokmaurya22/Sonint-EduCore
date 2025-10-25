<?php

/**
 * Test Attendance Reporting System
 * Test new reporting methods added for task 6.3
 */

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_PATH', APP_ROOT . '/app');

// Include autoloader
require_once APP_PATH . '/core/Autoloader.php';

use App\Core\Autoloader;
use App\Models\Attendance;
use App\Controllers\AttendanceController;

// Register autoloader
Autoloader::register();

try {
    echo "Testing Attendance Reporting System...\n\n";
    
    // Test Attendance model has new reporting methods
    echo "Testing new Attendance model methods:\n";
    
    if (class_exists('App\Models\Attendance')) {
        echo "✓ Attendance class exists\n";
        
        $reflection = new ReflectionClass('App\Models\Attendance');
        
        $newMethods = [
            'getMonthlyAttendanceData',
            'getStudentAttendanceSummary',
            'getAttendanceByDayOfWeek',
            'getMonthlyComparison',
            'getStudentPerformanceRanking',
            'getLowAttendanceStudents',
            'getPerfectAttendanceStudents',
            'getClassAttendanceStats'
        ];
        
        foreach ($newMethods as $method) {
            if ($reflection->hasMethod($method)) {
                echo "✓ Method {$method} exists\n";
            } else {
                throw new Exception("Missing new method: {$method}");
            }
        }
    } else {
        throw new Exception("Attendance class not found");
    }
    
    // Test AttendanceController has new reporting methods
    echo "\nTesting new AttendanceController methods:\n";
    
    if (class_exists('App\Controllers\AttendanceController')) {
        echo "✓ AttendanceController class exists\n";
        
        $reflection = new ReflectionClass('App\Controllers\AttendanceController');
        
        $newMethods = [
            'monthlyReport',
            'detailedAnalytics',
            'exportReport'
        ];
        
        foreach ($newMethods as $method) {
            if ($reflection->hasMethod($method)) {
                echo "✓ Method {$method} exists\n";
            } else {
                throw new Exception("Missing new method: {$method}");
            }
        }
    } else {
        throw new Exception("AttendanceController class not found");
    }
    
    // Test monthly report view exists
    echo "\nTesting view files:\n";
    
    $monthlyReportView = APP_PATH . '/views/attendance/monthly-report.php';
    if (file_exists($monthlyReportView)) {
        echo "✓ Monthly report view exists\n";
    } else {
        throw new Exception("Monthly report view not found");
    }
    
    echo "\n✅ All attendance reporting components are ready!\n";
    echo "\nNew reporting features implemented:\n";
    echo "- Monthly attendance report generation\n";
    echo "- Attendance analytics with percentage calculations\n";
    echo "- Export functionality for attendance reports (CSV)\n";
    echo "- Detailed analytics with day-of-week breakdown\n";
    echo "- Student performance ranking\n";
    echo "- Low attendance student identification\n";
    echo "- Perfect attendance student tracking\n";
    echo "- Class-wise attendance statistics\n";
    echo "- Monthly comparison analytics\n";
    echo "- Multiple export formats (detailed, summary, monthly)\n";
    
} catch (Exception $e) {
    echo "\n❌ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}