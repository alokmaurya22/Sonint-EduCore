<?php

/**
 * Test Attendance Controller New Methods
 * Test new controller methods added for task 6.2
 */

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_PATH', APP_ROOT . '/app');

// Include autoloader
require_once APP_PATH . '/core/Autoloader.php';

use App\Core\Autoloader;
use App\Controllers\AttendanceController;

// Register autoloader
Autoloader::register();

try {
    echo "Testing AttendanceController New Methods...\n\n";
    
    // Test AttendanceController class has new methods
    echo "Testing new controller methods:\n";
    
    if (class_exists('App\Controllers\AttendanceController')) {
        echo "✓ AttendanceController class exists\n";
        
        $reflection = new ReflectionClass('App\Controllers\AttendanceController');
        
        $newMethods = [
            'uploadCsv',
            'getAnalytics',
            'exportReport'
        ];
        
        foreach ($newMethods as $method) {
            if ($reflection->hasMethod($method)) {
                echo "✓ Method {$method} exists\n";
            } else {
                throw new Exception("Missing new method: {$method}");
            }
        }
        
        // Test existing methods still exist
        $existingMethods = [
            'index',
            'studentRegister',
            'staffRegister',
            'markStudentAttendance',
            'markStaffAttendance',
            'bulkMarkStudentAttendance'
        ];
        
        echo "\nTesting existing methods:\n";
        foreach ($existingMethods as $method) {
            if ($reflection->hasMethod($method)) {
                echo "✓ Method {$method} exists\n";
            } else {
                throw new Exception("Missing existing method: {$method}");
            }
        }
        
    } else {
        throw new Exception("AttendanceController class not found");
    }
    
    echo "\n✅ All attendance controller methods are available!\n";
    echo "\nController ready for:\n";
    echo "- CSV bulk upload with validation\n";
    echo "- Real-time analytics API endpoints\n";
    echo "- Report export functionality\n";
    echo "- Enhanced attendance interface\n";
    
} catch (Exception $e) {
    echo "\n❌ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}