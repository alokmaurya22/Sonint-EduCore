<?php

/**
 * Test Attendance Analytics Methods
 * Test new analytics methods added for task 6.2
 */

// Define application constants
define('APP_ROOT', __DIR__);
define('APP_PATH', APP_ROOT . '/app');

// Include autoloader
require_once APP_PATH . '/core/Autoloader.php';

use App\Core\Autoloader;
use App\Models\Attendance;

// Register autoloader
Autoloader::register();

try {
    echo "Testing Attendance Analytics Methods...\n\n";
    
    // Test Attendance class has new analytics methods
    echo "Testing new analytics methods:\n";
    
    if (class_exists('App\Models\Attendance')) {
        echo "✓ Attendance class exists\n";
        
        $reflection = new ReflectionClass('App\Models\Attendance');
        
        $newMethods = [
            'getAttendanceTrends',
            'getStatusDistribution',
            'getClassWiseSummary',
            'getReportData'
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
    
    echo "\n✅ All attendance analytics methods are available!\n";
    echo "\nNew analytics features ready for:\n";
    echo "- Attendance trend charts\n";
    echo "- Status distribution pie charts\n";
    echo "- Class-wise attendance summaries\n";
    echo "- CSV report data export\n";
    echo "- Period-based analytics (week/month/year)\n";
    
} catch (Exception $e) {
    echo "\n❌ Test failed: " . $e->getMessage() . "\n";
    exit(1);
}