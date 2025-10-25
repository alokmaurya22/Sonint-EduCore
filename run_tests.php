<?php

/**
 * Simple Test Runner
 * Runs basic tests for database operations
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Database;
use App\Models\School;
use App\Models\User;
use App\Models\Student;

// Initialize autoloader
$autoloader = new Autoloader();
$autoloader->register();

// Define APP_ROOT constant
define('APP_ROOT', __DIR__);

// Load environment variables if .env file exists
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

class SimpleTestRunner
{
    private $db;
    private $passed = 0;
    private $failed = 0;

    public function __construct()
    {
        // Use test database or create temporary tables
        $this->db = new Database([
            'host' => $_ENV['DB_HOST'] ?? 'localhost',
            'database' => $_ENV['DB_DATABASE'] ?? 'educore',
            'username' => $_ENV['DB_USERNAME'] ?? 'root',
            'password' => $_ENV['DB_PASSWORD'] ?? '',
            'charset' => 'utf8mb4'
        ]);
    }

    public function run()
    {
        echo "Running Database Tests...\n\n";

        $this->testDatabaseConnection();
        $this->testDatabaseOperations();
        $this->testModelOperations();
        $this->testQueryBuilder();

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

    private function testDatabaseConnection()
    {
        echo "Testing Database Connection:\n";
        
        try {
            $connection = $this->db->getConnection();
            $this->assert($connection instanceof PDO, "Database connection established");
        } catch (Exception $e) {
            $this->assert(false, "Database connection failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testDatabaseOperations()
    {
        echo "Testing Database Operations:\n";
        
        try {
            // Test table exists check
            $exists = $this->db->tableExists('schools');
            $this->assert($exists, "Schools table exists");
            
            // Test insert operation
            $testData = [
                'name' => 'Test School ' . rand(1000, 9999),
                'code' => 'TEST' . rand(1000, 9999),
                'email' => 'test' . rand(1000, 9999) . '@school.com'
            ];
            
            $id = $this->db->insert('schools', $testData);
            $this->assert(!empty($id), "Insert operation successful");
            
            // Test select operation
            $stmt = $this->db->execute("SELECT * FROM schools WHERE id = ?", [$id]);
            $result = $stmt->fetch();
            $this->assert($result !== false, "Select operation successful");
            $this->assert($result['name'] === $testData['name'], "Data integrity maintained");
            
            // Test update operation
            $updateData = ['name' => 'Updated School Name'];
            $affected = $this->db->update('schools', $updateData, ['id' => $id]);
            $this->assert($affected === 1, "Update operation successful");
            
            // Test delete operation
            $affected = $this->db->delete('schools', ['id' => $id]);
            $this->assert($affected === 1, "Delete operation successful");
            
        } catch (Exception $e) {
            $this->assert(false, "Database operations failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testModelOperations()
    {
        echo "Testing Model Operations:\n";
        
        try {
            // Test model creation
            $school = new School($this->db);
            $school->fill([
                'name' => 'Model Test School',
                'code' => 'MODEL' . rand(1000, 9999),
                'email' => 'model@test.com'
            ]);
            
            $saved = $school->save();
            $this->assert($saved, "Model save operation successful");
            $this->assert(!empty($school->id), "Model ID assigned after save");
            
            // Test model find
            $found = School::find($school->id);
            $this->assert($found !== null, "Model find operation successful");
            $this->assert($found->name === 'Model Test School', "Model data retrieved correctly");
            
            // Test model update
            $found->name = 'Updated Model School';
            $updated = $found->save();
            $this->assert($updated, "Model update operation successful");
            
            // Test model delete
            $deleted = $found->delete();
            $this->assert($deleted, "Model delete operation successful");
            
        } catch (Exception $e) {
            $this->assert(false, "Model operations failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testQueryBuilder()
    {
        echo "Testing Query Builder:\n";
        
        try {
            // Create test data
            $school1 = new School($this->db);
            $school1->fill([
                'name' => 'QB Test School 1',
                'code' => 'QB1' . rand(1000, 9999),
                'email' => 'qb1@test.com'
            ]);
            $school1->save();
            
            $school2 = new School($this->db);
            $school2->fill([
                'name' => 'QB Test School 2',
                'code' => 'QB2' . rand(1000, 9999),
                'email' => 'qb2@test.com'
            ]);
            $school2->save();
            
            // Test where query
            $results = School::where('name', 'QB Test School 1')->get();
            $this->assert(count($results) === 1, "Query builder where clause works");
            
            // Test multiple conditions
            $results = School::where('name', 'LIKE', 'QB Test School%')->get();
            $this->assert(count($results) >= 2, "Query builder LIKE clause works");
            
            // Clean up
            $school1->delete();
            $school2->delete();
            
        } catch (Exception $e) {
            $this->assert(false, "Query builder operations failed: " . $e->getMessage());
        }
        
        echo "\n";
    }
}

try {
    $runner = new SimpleTestRunner();
    $runner->run();
} catch (Exception $e) {
    echo "Test runner failed: " . $e->getMessage() . "\n";
    exit(1);
}