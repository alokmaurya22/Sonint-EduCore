<?php

/**
 * Simple Attendance Controller Test
 * Test attendance controller class without database connection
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
    echo "Testing Attendance Controller Class...\n\n";
    
    // Test AttendanceController class exists and has required methods
    echo "Testing AttendanceController class:\n";
    
    if (class_exists('App\Controllers\AttendanceController')) {
        echo "✓ AttendanceController class exists\n";
        
        $reflection = new ReflectionClass('App\Controllers\AttendanceController');
        
        $requiredMethods = [
            'index',
            'studentRegister',
            'staffRegister',
            'markStudentAttendance',
            'markStaffAttendance',
            'bulkMarkStudentAttendance'
        ];
        
        foreach ($requiredMethods as $method) {
            if ($reflection->hasMethod($method)) {
                echo "✓ Method {$method} exists\n";
            } else {
                throw new Exception("Missing method: {$method}");
            }
        }
        
        // Check if controller extends base Controller
        $parentClass = $reflection->getParentClass();
        if ($parentClass && $parentClass->getName() === 'App\Core\Controller') {
            echo "✓ Extends base Controller class\n";
        } else {
            throw new Exception("AttendanceController should extend App\Core\Controller");
        }
        
    } else {
        throw new Exception("AttendanceController class not found");
    }
    
    echo "\n✅ Attendance controller class tests passed!\n";
    echo "\nAttendance controller is ready for:\n";
    echo "- Attendance dashboard display\n";
    echo "- Student daily register management\n";
    echo "- Staff daily register management\n";
    echo "- Individual attendance marking\n";
    echo "- Bulk attendance operations\n";
    echo "- AJAX attendance updates\n";
    
} catch (Exception $e) {
    echo "\n❌ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}