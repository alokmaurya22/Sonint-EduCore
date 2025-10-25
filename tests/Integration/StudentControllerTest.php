<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Controllers\StudentController;
use App\Core\Request;
use App\Core\Auth;
use App\Core\SessionManager;
use App\Models\Student;
use App\Models\User;
use App\Models\School;

/**
 * Student Controller Integration Tests
 * Tests student controller functionality including CRUD operations and search
 */
class StudentControllerTest extends TestCase
{
    private $testSchool;
    private $testUser;
    private $controller;
    private $auth;
    private $session;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test school and user
        $this->testSchool = $this->createTestSchool();
        $this->testUser = $this->createTestUser([
            'role' => 'admin',
            'school_id' => $this->testSchool['id']
        ]);
        
        // Mock dependencies
        $this->auth = $this->createMock(Auth::class);
        $this->session = $this->createMock(SessionManager::class);
        
        // Configure auth mock
        $user = new User();
        $user->fill($this->testUser);
        $this->auth->method('check')->willReturn(true);
        $this->auth->method('user')->willReturn($user);
        
        // Configure session mock
        $this->session->method('getCsrfToken')->willReturn('test_token');
        $this->session->method('verifyCsrfToken')->willReturn(true);
    }

    /**
     * Test student index with search functionality
     */
    public function testStudentIndexWithSearch(): void
    {
        // Create test students
        $student1 = $this->createTestStudent([
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'admission_number' => 'SEARCH001',
            'school_id' => $this->testSchool['id']
        ]);

        $student2 = $this->createTestStudent([
            'first_name' => 'Bob',
            'last_name' => 'Smith',
            'admission_number' => 'SEARCH002',
            'school_id' => $this->testSchool['id']
        ]);

        // Test search by name
        $searchResults = Student::search('Alice', $this->testSchool['id']);
        $this->assertCount(1, $searchResults);
        $this->assertEquals('Alice', $searchResults[0]->first_name);

        // Test search by admission number
        $searchResults = Student::search('SEARCH002', $this->testSchool['id']);
        $this->assertCount(1, $searchResults);
        $this->assertEquals('Bob', $searchResults[0]->first_name);

        // Test empty search
        $searchResults = Student::search('', $this->testSchool['id']);
        $this->assertGreaterThanOrEqual(2, count($searchResults));
    }

    /**
     * Test student search with pagination
     */
    public function testStudentSearchWithPagination(): void
    {
        // Create multiple test students
        for ($i = 1; $i <= 25; $i++) {
            $this->createTestStudent([
                'first_name' => 'Student',
                'last_name' => 'Number' . $i,
                'admission_number' => 'PAGE' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'school_id' => $this->testSchool['id']
            ]);
        }

        // Test pagination
        $results = Student::searchWithPagination([
            'school_id' => $this->testSchool['id']
        ], 10, 1);

        $this->assertArrayHasKey('data', $results);
        $this->assertArrayHasKey('total', $results);
        $this->assertArrayHasKey('per_page', $results);
        $this->assertArrayHasKey('current_page', $results);
        $this->assertArrayHasKey('last_page', $results);

        $this->assertCount(10, $results['data']);
        $this->assertEquals(10, $results['per_page']);
        $this->assertEquals(1, $results['current_page']);
        $this->assertGreaterThanOrEqual(25, $results['total']);
    }

    /**
     * Test student search with filters
     */
    public function testStudentSearchWithFilters(): void
    {
        // Create students with different attributes
        $this->createTestStudent([
            'first_name' => 'Male',
            'last_name' => 'Student',
            'gender' => 'male',
            'admission_date' => '2024-01-15',
            'status' => 'active',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'first_name' => 'Female',
            'last_name' => 'Student',
            'gender' => 'female',
            'admission_date' => '2023-01-15',
            'status' => 'active',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'first_name' => 'Transferred',
            'last_name' => 'Student',
            'gender' => 'male',
            'status' => 'transferred',
            'school_id' => $this->testSchool['id']
        ]);

        // Test gender filter
        $results = Student::searchWithPagination([
            'school_id' => $this->testSchool['id'],
            'gender' => 'male'
        ], 20, 1);

        foreach ($results['data'] as $student) {
            $this->assertEquals('male', $student->gender);
        }

        // Test status filter
        $results = Student::searchWithPagination([
            'school_id' => $this->testSchool['id'],
            'status' => 'active'
        ], 20, 1);

        foreach ($results['data'] as $student) {
            $this->assertEquals('active', $student->status);
        }

        // Test admission year filter
        $results = Student::searchWithPagination([
            'school_id' => $this->testSchool['id'],
            'admission_year' => '2024'
        ], 20, 1);

        $this->assertGreaterThanOrEqual(1, count($results['data']));
    }

    /**
     * Test student search with sorting
     */
    public function testStudentSearchWithSorting(): void
    {
        // Create students with different names
        $this->createTestStudent([
            'first_name' => 'Zebra',
            'last_name' => 'Last',
            'admission_number' => 'SORT001',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'first_name' => 'Alpha',
            'last_name' => 'First',
            'admission_number' => 'SORT002',
            'school_id' => $this->testSchool['id']
        ]);

        // Test ascending sort by first name
        $results = Student::searchWithPagination([
            'school_id' => $this->testSchool['id'],
            'sort_by' => 'first_name',
            'sort_order' => 'ASC'
        ], 20, 1);

        $firstNames = array_map(function($student) {
            return $student->first_name;
        }, $results['data']);

        $this->assertTrue($this->isArraySorted($firstNames));

        // Test descending sort by first name
        $results = Student::searchWithPagination([
            'school_id' => $this->testSchool['id'],
            'sort_by' => 'first_name',
            'sort_order' => 'DESC'
        ], 20, 1);

        $firstNames = array_map(function($student) {
            return $student->first_name;
        }, $results['data']);

        $this->assertTrue($this->isArraySorted($firstNames, false));
    }

    /**
     * Test student creation validation
     */
    public function testStudentCreationValidation(): void
    {
        $student = new Student();
        
        // Test with empty data
        $errors = $student->validate();
        $this->assertNotEmpty($errors);
        
        // Test with valid data
        $student->fill([
            'admission_number' => 'VALID001',
            'first_name' => 'Valid',
            'last_name' => 'Student',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'guardian_name' => 'Guardian Name',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);
        
        $errors = $student->validate();
        $this->assertEmpty($errors);
    }

    /**
     * Test student update functionality
     */
    public function testStudentUpdate(): void
    {
        // Create a student
        $studentData = $this->createTestStudent([
            'first_name' => 'Original',
            'last_name' => 'Name',
            'school_id' => $this->testSchool['id']
        ]);

        $student = Student::find($studentData['id']);
        $this->assertNotNull($student);

        // Update student
        $student->first_name = 'Updated';
        $student->last_name = 'Name';
        $result = $student->save();

        $this->assertTrue($result);

        // Verify update
        $updatedStudent = Student::find($studentData['id']);
        $this->assertEquals('Updated', $updatedStudent->first_name);
    }

    /**
     * Test student deletion
     */
    public function testStudentDeletion(): void
    {
        // Create a student
        $studentData = $this->createTestStudent([
            'school_id' => $this->testSchool['id']
        ]);

        $student = Student::find($studentData['id']);
        $this->assertNotNull($student);

        // Delete student
        $result = $student->delete();
        $this->assertTrue($result);

        // Verify deletion
        $deletedStudent = Student::find($studentData['id']);
        $this->assertNull($deletedStudent);
    }

    /**
     * Test bulk operations
     */
    public function testBulkOperations(): void
    {
        // Create test students
        $student1 = Student::create([
            'admission_number' => 'BULK001',
            'first_name' => 'Bulk',
            'last_name' => 'Student1',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'class_id' => 1,
            'guardian_name' => 'Guardian',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        $student2 = Student::create([
            'admission_number' => 'BULK002',
            'first_name' => 'Bulk',
            'last_name' => 'Student2',
            'date_of_birth' => '2010-01-01',
            'gender' => 'female',
            'class_id' => 1,
            'guardian_name' => 'Guardian',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        // Test bulk promotion
        $results = Student::bulkPromote([$student1->id, $student2->id], 2, 1);
        $this->assertCount(2, $results['success']);
        $this->assertEmpty($results['failed']);

        // Test bulk transfer
        $newSchool = $this->createTestSchool(['name' => 'Transfer School', 'code' => 'TRANS']);
        $results = Student::bulkTransfer([$student1->id, $student2->id], $newSchool['id']);
        $this->assertCount(2, $results['success']);
        $this->assertEmpty($results['failed']);

        // Test bulk archive
        $results = Student::bulkArchive([$student1->id, $student2->id]);
        $this->assertCount(2, $results['success']);
        $this->assertEmpty($results['failed']);
    }

    /**
     * Test student statistics generation
     */
    public function testStudentStatistics(): void
    {
        // Create students with different attributes
        $this->createTestStudent([
            'gender' => 'male',
            'status' => 'active',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'gender' => 'female',
            'status' => 'active',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'gender' => 'male',
            'status' => 'transferred',
            'school_id' => $this->testSchool['id']
        ]);

        $stats = Student::getStatistics($this->testSchool['id']);

        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('active', $stats);
        $this->assertArrayHasKey('transferred', $stats);
        $this->assertArrayHasKey('male', $stats);
        $this->assertArrayHasKey('female', $stats);

        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(2, $stats['active']);
        $this->assertEquals(1, $stats['transferred']);
    }

    /**
     * Test data export functionality
     */
    public function testDataExport(): void
    {
        // Create test students
        $this->createTestStudent([
            'first_name' => 'Export',
            'last_name' => 'Student1',
            'admission_number' => 'EXP001',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'first_name' => 'Export',
            'last_name' => 'Student2',
            'admission_number' => 'EXP002',
            'school_id' => $this->testSchool['id']
        ]);

        // Test export
        $data = Student::exportData(['school_id' => $this->testSchool['id']]);

        $this->assertNotEmpty($data);
        $this->assertArrayHasKey('admission_number', $data[0]);
        $this->assertArrayHasKey('first_name', $data[0]);
        $this->assertArrayHasKey('last_name', $data[0]);
        $this->assertArrayHasKey('full_name', $data[0]);
        $this->assertArrayHasKey('gender', $data[0]);
        $this->assertArrayHasKey('status', $data[0]);
    }

    /**
     * Test admission number generation
     */
    public function testAdmissionNumberGeneration(): void
    {
        $admissionNumber1 = Student::generateAdmissionNumber($this->testSchool['id']);
        $admissionNumber2 = Student::generateAdmissionNumber($this->testSchool['id']);

        $this->assertNotEmpty($admissionNumber1);
        $this->assertNotEmpty($admissionNumber2);
        $this->assertNotEquals($admissionNumber1, $admissionNumber2);
        $this->assertStringContainsString(date('Y'), $admissionNumber1);
        $this->assertStringContainsString(date('Y'), $admissionNumber2);
    }

    /**
     * Test student age validation
     */
    public function testStudentAgeValidation(): void
    {
        $student = new Student();

        // Test valid age (10 years old)
        $student->date_of_birth = date('Y-m-d', strtotime('-10 years'));
        $errors = $student->validateAge(5, 18);
        $this->assertEmpty($errors);

        // Test too young (1 year old)
        $student->date_of_birth = date('Y-m-d', strtotime('-1 year'));
        $errors = $student->validateAge(5, 18);
        $this->assertNotEmpty($errors);

        // Test too old (25 years old)
        $student->date_of_birth = date('Y-m-d', strtotime('-25 years'));
        $errors = $student->validateAge(5, 18);
        $this->assertNotEmpty($errors);
    }

    /**
     * Helper method to check if array is sorted
     */
    private function isArraySorted(array $array, bool $ascending = true): bool
    {
        $count = count($array);
        for ($i = 1; $i < $count; $i++) {
            if ($ascending) {
                if ($array[$i] < $array[$i - 1]) {
                    return false;
                }
            } else {
                if ($array[$i] > $array[$i - 1]) {
                    return false;
                }
            }
        }
        return true;
    }
}