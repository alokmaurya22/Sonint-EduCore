<?php

/**
 * Simple Attendance Model Test
 * Test attendance model classes without database connection
 */

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_PATH', APP_ROOT . '/app');

// Include autoloader
require_once APP_PATH . '/core/Autoloader.php';

use App\Core\Autoloader;
use App\Models\Attendance;
use App\Models\StaffAttendance;

// Register autoloader
Autoloader::register();

try {
    echo "Testing Attendance Model Classes...\n\n";
    
    // Test Attendance class exists and has required methods
    echo "Testing Attendance class:\n";
    
    if (class_exists('App\Models\Attendance')) {
        echo "✓ Attendance class exists\n";
        
        $reflection = new ReflectionClass('App\Models\Attendance');
        
        $requiredMethods = [
            'markAttendance',
            'bulkMarkAttendance', 
            'getDailyRegister',
            'getStatusColorCode',
            'getAttendanceSummary',
            'getAttendanceStats'
        ];
        
        foreach ($requiredMethods as $method) {
            if ($reflection->hasMethod($method)) {
                echo "✓ Method {$method} exists\n";
            } else {
                throw new Exception("Missing method: {$method}");
            }
        }
    } else {
        throw new Exception("Attendance class not found");
    }
    
    // Test StaffAttendance class exists and has required methods
    echo "\nTesting StaffAttendance class:\n";
    
    if (class_exists('App\Models\StaffAttendance')) {
        echo "✓ StaffAttendance class exists\n";
        
        $reflection = new ReflectionClass('App\Models\StaffAttendance');
        
        $requiredMethods = [
            'markAttendance',
            'bulkMarkAttendance',
            'getStaffAttendanceForDate',
            'getAttendanceStats'
        ];
        
        foreach ($requiredMethods as $method) {
            if ($reflection->hasMethod($method)) {
                echo "✓ Method {$method} exists\n";
            } else {
                throw new Exception("Missing method: {$method}");
            }
        }
    } else {
        throw new Exception("StaffAttendance class not found");
    }
    
    // Test color code mapping
    echo "\nTesting color code mapping:\n";
    
    $statusColors = [
        'present' => 'success',
        'absent' => 'danger', 
        'leave' => 'warning',
        'late' => 'info',
        'not_marked' => 'secondary'
    ];
    
    foreach ($statusColors as $status => $expectedColor) {
        $color = Attendance::getStatusColorCode($status);
        if ($color === $expectedColor) {
            echo "✓ Status '{$status}' maps to '{$color}'\n";
        } else {
            throw new Exception("Status '{$status}' should map to '{$expectedColor}', got '{$color}'");
        }
    }
    
    echo "\n✅ All attendance model class tests passed!\n";
    echo "\nAttendance models are ready for:\n";
    echo "- Student attendance tracking\n";
    echo "- Staff attendance tracking\n";
    echo "- Daily register functionality\n";
    echo "- Bulk attendance marking\n";
    echo "- Color-coded status display\n";
    echo "- Attendance statistics and summaries\n";
    
} catch (Exception $e) {
    echo "\n❌ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}