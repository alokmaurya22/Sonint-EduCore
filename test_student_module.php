<?php

/**
 * Student Module Test Runner
 * Simple test runner for student module functionality
 */

require_once __DIR__ . '/app/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Database;
use App\Models\Student;
use App\Models\School;
use App\Models\User;
use App\Core\FileUpload;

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

class StudentModuleTestRunner
{
    private $db;
    private $passed = 0;
    private $failed = 0;
    private $testSchool;

    public function __construct()
    {
        try {
            // Use test database configuration
            $this->db = new Database([
                'host' => $_ENV['DB_HOST'] ?? 'localhost',
                'database' => $_ENV['DB_DATABASE'] ?? 'educore',
                'username' => $_ENV['DB_USERNAME'] ?? 'root',
                'password' => $_ENV['DB_PASSWORD'] ?? '',
                'charset' => 'utf8mb4'
            ]);
            
            // Create test school
            $this->createTestSchool();
        } catch (Exception $e) {
            echo "Failed to initialize test environment: " . $e->getMessage() . "\n";
            exit(1);
        }
    }

    public function run()
    {
        echo "Running Student Module Tests...\n\n";

        $this->testStudentCRUDOperations();
        $this->testStudentValidation();
        $this->testStudentSearchFunctionality();
        $this->testFileUploadValidation();
        $this->testStudentBusinessLogic();

        echo "\n" . str_repeat("=", 60) . "\n";
        echo "Student Module Test Results: {$this->passed} passed, {$this->failed} failed\n";
        
        // Clean up test data
        $this->cleanup();
        
        if ($this->failed > 0) {
            echo "Some tests failed!\n";
            exit(1);
        } else {
            echo "All student module tests passed!\n";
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

    private function createTestSchool()
    {
        $school = new School($this->db);
        $school->fill([
            'name' => 'Test School for Student Module',
            'code' => 'STTEST' . rand(1000, 9999),
            'email' => 'studenttest@school.com',
            'subscription_status' => 'active'
        ]);
        $school->save();
        $this->testSchool = $school;
    }

    private function testStudentCRUDOperations()
    {
        echo "Testing Student CRUD Operations:\n";
        
        try {
            // Test Create
            $studentData = [
                'admission_number' => 'TEST' . rand(10000, 99999),
                'first_name' => 'John',
                'last_name' => 'Doe',
                'date_of_birth' => '2010-05-15',
                'gender' => 'male',
                'guardian_name' => 'Jane Doe',
                'guardian_phone' => '9876543210',
                'guardian_email' => 'jane@example.com',
                'admission_date' => '2024-01-15',
                'school_id' => $this->testSchool->id,
                'status' => 'active'
            ];

            $student = Student::create($studentData);
            $this->assert($student !== null, "Student creation successful");
            $this->assert($student->first_name === 'John', "Student data saved correctly");

            // Test Read
            $foundStudent = Student::find($student->id);
            $this->assert($foundStudent !== null, "Student retrieval successful");
            $this->assert($foundStudent->admission_number === $studentData['admission_number'], "Student data retrieved correctly");

            // Test Update
            $foundStudent->first_name = 'Updated John';
            $updated = $foundStudent->save();
            $this->assert($updated, "Student update successful");
            
            $updatedStudent = Student::find($student->id);
            $this->assert($updatedStudent->first_name === 'Updated John', "Student update data persisted");

            // Test Delete
            $deleted = $updatedStudent->delete();
            $this->assert($deleted, "Student deletion successful");
            
            $deletedStudent = Student::find($student->id);
            $this->assert($deletedStudent === null, "Student deletion verified");

        } catch (Exception $e) {
            $this->assert(false, "Student CRUD operations failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testStudentValidation()
    {
        echo "Testing Student Validation:\n";
        
        try {
            // Test validation with empty data
            $student = new Student($this->db);
            $errors = $student->validate();
            $this->assert(!empty($errors), "Validation catches empty required fields");
            $this->assert(isset($errors['admission_number']), "Validation requires admission number");
            $this->assert(isset($errors['first_name']), "Validation requires first name");
            $this->assert(isset($errors['last_name']), "Validation requires last name");

            // Test validation with invalid gender
            $student->fill([
                'admission_number' => 'VALID001',
                'first_name' => 'Test',
                'last_name' => 'Student',
                'date_of_birth' => '2010-01-01',
                'gender' => 'invalid_gender',
                'guardian_name' => 'Guardian',
                'guardian_phone' => '9876543210',
                'admission_date' => '2024-01-15',
                'school_id' => $this->testSchool->id
            ]);
            
            $errors = $student->validate();
            $this->assert(isset($errors['gender']), "Validation catches invalid gender");

            // Test validation with valid data
            $student->gender = 'male';
            $errors = $student->validate();
            $this->assert(empty($errors), "Validation passes with valid data");

        } catch (Exception $e) {
            $this->assert(false, "Student validation failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testStudentSearchFunctionality()
    {
        echo "Testing Student Search Functionality:\n";
        
        try {
            // Create test students for search
            $student1 = Student::create([
                'admission_number' => 'SEARCH001',
                'first_name' => 'Alice',
                'last_name' => 'Johnson',
                'date_of_birth' => '2010-01-01',
                'gender' => 'female',
                'guardian_name' => 'Parent Johnson',
                'guardian_phone' => '9876543210',
                'admission_date' => '2024-01-15',
                'school_id' => $this->testSchool->id
            ]);

            $student2 = Student::create([
                'admission_number' => 'SEARCH002',
                'first_name' => 'Bob',
                'last_name' => 'Smith',
                'date_of_birth' => '2010-01-01',
                'gender' => 'male',
                'guardian_name' => 'Parent Smith',
                'guardian_phone' => '9876543210',
                'admission_date' => '2023-01-15',
                'school_id' => $this->testSchool->id
            ]);

            // Test search by first name
            $results = Student::search('Alice', $this->testSchool->id);
            $this->assert(count($results) >= 1, "Search by first name works");
            $found = false;
            foreach ($results as $result) {
                if ($result->first_name === 'Alice') {
                    $found = true;
                    break;
                }
            }
            $this->assert($found, "Search returns correct student by first name");

            // Test search by admission number
            $results = Student::search('SEARCH002', $this->testSchool->id);
            $this->assert(count($results) >= 1, "Search by admission number works");
            $found = false;
            foreach ($results as $result) {
                if ($result->admission_number === 'SEARCH002') {
                    $found = true;
                    break;
                }
            }
            $this->assert($found, "Search returns correct student by admission number");

            // Test search with filters
            $results = Student::search('', $this->testSchool->id, ['gender' => 'male']);
            $this->assert(count($results) >= 1, "Search with gender filter works");
            foreach ($results as $result) {
                $this->assert($result->gender === 'male', "Gender filter returns only male students");
                break; // Check at least one result
            }

            // Test search with admission year filter
            $results = Student::search('', $this->testSchool->id, ['admission_year' => '2024']);
            $this->assert(count($results) >= 1, "Search with admission year filter works");

            // Clean up test students
            $student1->delete();
            $student2->delete();

        } catch (Exception $e) {
            $this->assert(false, "Student search functionality failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testFileUploadValidation()
    {
        echo "Testing File Upload Validation:\n";
        
        try {
            $fileUpload = new FileUpload();

            // Test file size validation
            $largeFile = [
                'name' => 'large.jpg',
                'type' => 'image/jpeg',
                'tmp_name' => '/tmp/test',
                'error' => UPLOAD_ERR_OK,
                'size' => 10 * 1024 * 1024 // 10MB
            ];

            try {
                $fileUpload->upload($largeFile, 'test', [
                    'allowed_types' => ['jpg', 'jpeg', 'png'],
                    'max_size' => 2 * 1024 * 1024 // 2MB limit
                ]);
                $this->assert(false, "File size validation should fail for large files");
            } catch (Exception $e) {
                $this->assert(strpos($e->getMessage(), 'File size exceeds') !== false, "File size validation works");
            }

            // Test file type validation
            $invalidFile = [
                'name' => 'test.exe',
                'type' => 'application/octet-stream',
                'tmp_name' => '/tmp/test',
                'error' => UPLOAD_ERR_OK,
                'size' => 1024
            ];

            try {
                $fileUpload->upload($invalidFile, 'test', [
                    'allowed_types' => ['jpg', 'jpeg', 'png']
                ]);
                $this->assert(false, "File type validation should fail for invalid types");
            } catch (Exception $e) {
                $this->assert(strpos($e->getMessage(), 'File type not allowed') !== false, "File type validation works");
            }

            // Test upload error handling
            $errorFile = [
                'name' => 'test.jpg',
                'type' => 'image/jpeg',
                'tmp_name' => '/tmp/test',
                'error' => UPLOAD_ERR_NO_FILE,
                'size' => 0
            ];

            try {
                $fileUpload->upload($errorFile, 'test');
                $this->assert(false, "Upload error handling should catch errors");
            } catch (Exception $e) {
                $this->assert(strpos($e->getMessage(), 'No file was uploaded') !== false, "Upload error handling works");
            }

            // Test URL generation
            $url = $fileUpload->getUrl('students/photos/test.jpg');
            $this->assert($url === '/uploads/students/photos/test.jpg', "File URL generation works");

        } catch (Exception $e) {
            $this->assert(false, "File upload validation failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function testStudentBusinessLogic()
    {
        echo "Testing Student Business Logic:\n";
        
        try {
            // Test full name generation
            $student = new Student($this->db);
            $student->first_name = 'John';
            $student->last_name = 'Doe';
            $this->assert($student->getFullName() === 'John Doe', "Full name generation works");

            // Test age calculation
            $student->date_of_birth = '2010-01-01';
            $expectedAge = date('Y') - 2010;
            $this->assert($student->getAge() === $expectedAge, "Age calculation works");

            // Test active status check
            $student->status = 'active';
            $this->assert($student->isActive() === true, "Active status check works for active student");
            
            $student->status = 'transferred';
            $this->assert($student->isActive() === false, "Active status check works for non-active student");

            // Test admission number generation
            $admissionNumber = Student::generateAdmissionNumber($this->testSchool->id);
            $this->assert(!empty($admissionNumber), "Admission number generation works");
            $this->assert(strpos($admissionNumber, date('Y')) !== false, "Admission number contains current year");

            // Test photo URL generation
            $student->photo_path = null;
            $this->assert($student->getPhotoUrl() === '/assets/images/default-avatar.svg', "Default photo URL works");
            
            $student->photo_path = 'students/photos/test.jpg';
            $this->assert($student->getPhotoUrl() === '/uploads/students/photos/test.jpg', "Custom photo URL works");

            // Test document and photo paths
            $student->id = 123;
            $this->assert($student->getDocumentsPath() === 'students/123/documents', "Documents path generation works");
            $this->assert($student->getPhotosPath() === 'students/123/photos', "Photos path generation works");

            // Test age validation
            $student->date_of_birth = '2015-01-01'; // Around 9 years old
            $errors = $student->validateAge(5, 18);
            $this->assert(empty($errors), "Age validation passes for valid age");

            $student->date_of_birth = date('Y-m-d'); // Born today
            $errors = $student->validateAge(5, 18);
            $this->assert(!empty($errors), "Age validation fails for too young");

        } catch (Exception $e) {
            $this->assert(false, "Student business logic failed: " . $e->getMessage());
        }
        
        echo "\n";
    }

    private function cleanup()
    {
        try {
            // Clean up test school
            if ($this->testSchool && $this->testSchool->id) {
                $this->testSchool->delete();
            }
        } catch (Exception $e) {
            echo "Cleanup warning: " . $e->getMessage() . "\n";
        }
    }
}

try {
    $runner = new StudentModuleTestRunner();
    $runner->run();
} catch (Exception $e) {
    echo "Student module test runner failed: " . $e->getMessage() . "\n";
    exit(1);
}