<?php

/**
 * Core Functionality Test
 * Tests core classes without database dependency
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Container;
use App\Core\Migration;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

// Define APP_ROOT constant
define('APP_ROOT', __DIR__);

class CoreTestRunner
{
    private $passed = 0;
    private $failed = 0;

    public function run()
    {
        echo "Running Core Tests...\n\n";

        $this->testAutoloader();
        $this->testContainer();
        $this->testMigrationClass();

        echo "\n" . str_repeat("=", 50) . "\n";
        echo "Test Results: {$this->passed} passed, {$this->failed} failed\n";
        
        if ($this->failed > 0) {
            echo "Some tests failed!\n";
            exit(1);
        } else {
            echo "All tests passed!\n";
        }
    }

    private function assert($condition, $message)
    {
        if ($condition) {
            echo "✓ {$message}\n";
            $this->passed++;
        } else {
            echo "✗ {$message}\n";
            $this->failed++;
        }
    }

    private function testAutoloader()
    {
        echo "Testing Autoloader:\n";
        
        try {
            // Test that classes can be loaded
            $this->assert(class_exists('App\Core\Container'), "Container class loaded");
            $this->assert(class_exists('App\Core\Migration'), "Migration class loaded");
            $this->assert(class_exists('App\Models\School'), "School model loaded");
            $this->assert(class_exists('App\Models\User'), "User model loaded");
            
        } catch (Exception $e) {
            $this->assert(false, "Autoloader failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testContainer()
    {
        echo "Testing Container:\n";
        
        try {
            $container = Container::getInstance();
            $this->assert($container instanceof Container, "Container instance created");
            
            // Test singleton behavior
            $container2 = Container::getInstance();
            $this->assert($container === $container2, "Container is singleton");
            
            // Test binding
            $container->bind('test', function() {
                return 'test_value';
            });
            
            $this->assert($container->bound('test'), "Service binding works");
            
            $resolved = $container->resolve('test');
            $this->assert($resolved === 'test_value', "Service resolution works");
            
        } catch (Exception $e) {
            $this->assert(false, "Container test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testMigrationClass()
    {
        echo "Testing Migration Class:\n";
        
        try {
            // Test that migration class exists and has required methods
            $reflection = new ReflectionClass('App\Core\Migration');
            
            $this->assert($reflection->hasMethod('migrate'), "Migration has migrate method");
            $this->assert($reflection->hasMethod('rollback'), "Migration has rollback method");
            $this->assert($reflection->hasMethod('status'), "Migration has status method");
            
            // Test migration file exists
            $migrationFile = APP_ROOT . '/database/migrations/001_create_initial_schema.php';
            $this->assert(file_exists($migrationFile), "Initial migration file exists");
            
            // Test migration file structure
            $migrationClass = require $migrationFile;
            $this->assert(is_object($migrationClass), "Migration file returns object");
            $this->assert(method_exists($migrationClass, 'up'), "Migration has up method");
            $this->assert(method_exists($migrationClass, 'down'), "Migration has down method");
            
        } catch (Exception $e) {
            $this->assert(false, "Migration test failed: " . $e->getMessage());
        }
        
        echo "\n";
    }
}

try {
    $runner = new CoreTestRunner();
    $runner->run();
} catch (Exception $e) {
    echo "Core test runner failed: " . $e->getMessage() . "\n";
    exit(1);
}