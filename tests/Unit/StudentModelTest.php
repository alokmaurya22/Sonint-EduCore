<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Student;
use App\Models\School;
use App\Models\User;
use App\Core\ValidationException;

/**
 * Student Model Tests
 * Tests student CRUD operations, validation, and business logic
 */
class StudentModelTest extends TestCase
{
    private $testSchool;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->testSchool = $this->createTestSchool();
    }

    /**
     * Test student creation with valid data
     */
    public function testCreateStudentWithValidData(): void
    {
        $studentData = [
            'admission_number' => 'TEST2024001',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2010-05-15',
            'gender' => 'male',
            'guardian_name' => 'Jane Doe',
            'guardian_phone' => '9876543210',
            'guardian_email' => 'jane@example.com',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id'],
            'status' => 'active'
        ];

        $student = Student::create($studentData);

        $this->assertNotNull($student);
        $this->assertEquals('John', $student->first_name);
        $this->assertEquals('Doe', $student->last_name);
        $this->assertEquals('TEST2024001', $student->admission_number);
        $this->assertEquals('active', $student->status);
        $this->assertEquals($this->testSchool['id'], $student->school_id);
    }

    /**
     * Test student validation with required fields
     */
    public function testStudentValidationRequiredFields(): void
    {
        $student = new Student();
        $errors = $student->validate();

        $this->assertNotEmpty($errors);
        $this->assertArrayHasKey('admission_number', $errors);
        $this->assertArrayHasKey('first_name', $errors);
        $this->assertArrayHasKey('last_name', $errors);
        $this->assertArrayHasKey('date_of_birth', $errors);
        $this->assertArrayHasKey('gender', $errors);
        $this->assertArrayHasKey('guardian_name', $errors);
        $this->assertArrayHasKey('guardian_phone', $errors);
        $this->assertArrayHasKey('admission_date', $errors);
        $this->assertArrayHasKey('school_id', $errors);
    }

    /**
     * Test student validation with invalid gender
     */
    public function testStudentValidationInvalidGender(): void
    {
        $student = new Student();
        $student->fill([
            'admission_number' => 'TEST2024002',
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'date_of_birth' => '2010-03-20',
            'gender' => 'invalid_gender',
            'guardian_name' => 'John Smith',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        $errors = $student->validate();
        $this->assertArrayHasKey('gender', $errors);
    }

    /**
     * Test student full name generation
     */
    public function testGetFullName(): void
    {
        $student = new Student();
        $student->first_name = 'John';
        $student->last_name = 'Doe';

        $this->assertEquals('John Doe', $student->getFullName());
    }

    /**
     * Test student age calculation
     */
    public function testGetAge(): void
    {
        $student = new Student();
        $student->date_of_birth = '2010-01-01';

        $expectedAge = date('Y') - 2010;
        $this->assertEquals($expectedAge, $student->getAge());
    }

    /**
     * Test student active status check
     */
    public function testIsActive(): void
    {
        $student = new Student();
        $student->status = 'active';
        $this->assertTrue($student->isActive());

        $student->status = 'transferred';
        $this->assertFalse($student->isActive());
    }

    /**
     * Test admission number generation
     */
    public function testGenerateAdmissionNumber(): void
    {
        $admissionNumber = Student::generateAdmissionNumber($this->testSchool['id']);
        
        $this->assertNotEmpty($admissionNumber);
        $this->assertStringContainsString(date('Y'), $admissionNumber);
        $this->assertEquals(11, strlen($admissionNumber)); // TES2024001 format
    }

    /**
     * Test find student by admission number
     */
    public function testFindByAdmissionNumber(): void
    {
        $studentData = $this->createTestStudent([
            'admission_number' => 'FIND2024001',
            'school_id' => $this->testSchool['id']
        ]);

        $foundStudent = Student::findByAdmissionNumber('FIND2024001');
        
        $this->assertNotNull($foundStudent);
        $this->assertEquals('FIND2024001', $foundStudent->admission_number);
        $this->assertEquals($studentData['first_name'], $foundStudent->first_name);
    }

    /**
     * Test student search functionality
     */
    public function testSearchStudents(): void
    {
        // Create test students
        $this->createTestStudent([
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'admission_number' => 'SEARCH001',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'first_name' => 'Bob',
            'last_name' => 'Smith',
            'admission_number' => 'SEARCH002',
            'school_id' => $this->testSchool['id']
        ]);

        // Search by first name
        $results = Student::search('Alice', $this->testSchool['id']);
        $this->assertCount(1, $results);
        $this->assertEquals('Alice', $results[0]->first_name);

        // Search by admission number
        $results = Student::search('SEARCH002', $this->testSchool['id']);
        $this->assertCount(1, $results);
        $this->assertEquals('Bob', $results[0]->first_name);
    }

    /**
     * Test student search with filters
     */
    public function testSearchWithFilters(): void
    {
        // Create test students with different attributes
        $this->createTestStudent([
            'first_name' => 'Male',
            'last_name' => 'Student',
            'gender' => 'male',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'first_name' => 'Female',
            'last_name' => 'Student',
            'gender' => 'female',
            'admission_date' => '2023-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        // Filter by gender
        $results = Student::search('', $this->testSchool['id'], ['gender' => 'male']);
        $this->assertGreaterThanOrEqual(1, count($results));
        
        foreach ($results as $student) {
            $this->assertEquals('male', $student->gender);
        }

        // Filter by admission year
        $results = Student::search('', $this->testSchool['id'], ['admission_year' => '2024']);
        $this->assertGreaterThanOrEqual(1, count($results));
    }

    /**
     * Test student promotion
     */
    public function testPromoteStudent(): void
    {
        $student = Student::create([
            'admission_number' => 'PROMOTE001',
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'class_id' => 1,
            'guardian_name' => 'Guardian',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        $result = $student->promote(2, 1);
        
        $this->assertTrue($result);
        $this->assertEquals(2, $student->class_id);
        $this->assertEquals(1, $student->section_id);
        $this->assertNull($student->roll_number); // Should be reset
    }

    /**
     * Test student transfer
     */
    public function testTransferStudent(): void
    {
        $newSchool = $this->createTestSchool(['name' => 'New School', 'code' => 'NEW001']);
        
        $student = Student::create([
            'admission_number' => 'TRANSFER001',
            'first_name' => 'Transfer',
            'last_name' => 'Student',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'class_id' => 1,
            'guardian_name' => 'Guardian',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        $result = $student->transfer($newSchool['id'], 'Family relocation');
        
        $this->assertTrue($result);
        $this->assertEquals('transferred', $student->status);
        $this->assertEquals($newSchool['id'], $student->school_id);
        $this->assertNull($student->class_id);
        $this->assertNull($student->section_id);
        $this->assertNull($student->roll_number);
    }

    /**
     * Test student archive
     */
    public function testArchiveStudent(): void
    {
        $student = Student::create([
            'admission_number' => 'ARCHIVE001',
            'first_name' => 'Archive',
            'last_name' => 'Student',
            'date_of_birth' => '2010-01-01',
            'gender' => 'male',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        $result = $student->archive();
        
        $this->assertTrue($result);
        $this->assertEquals('graduated', $student->status);
    }

    /**
     * Test age validation
     */
    public function testValidateAge(): void
    {
        $student = new Student();
        
        // Test valid age
        $student->date_of_birth = '2015-01-01'; // Around 9 years old
        $errors = $student->validateAge(5, 18);
        $this->assertEmpty($errors);

        // Test too young
        $student->date_of_birth = date('Y-m-d'); // Born today
        $errors = $student->validateAge(5, 18);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('at least 5 years old', $errors[0]);

        // Test too old
        $student->date_of_birth = '1990-01-01'; // Around 34 years old
        $errors = $student->validateAge(5, 18);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('older than 18 years', $errors[0]);
    }

    /**
     * Test get next roll number
     */
    public function testGetNextRollNumber(): void
    {
        // Create students with roll numbers
        $this->createTestStudent([
            'class_id' => 1,
            'section_id' => 1,
            'roll_number' => 1,
            'school_id' => $this->testSchool['id']
        ]);

        $this->createTestStudent([
            'class_id' => 1,
            'section_id' => 1,
            'roll_number' => 2,
            'school_id' => $this->testSchool['id']
        ]);

        $nextRoll = Student::getNextRollNumber(1, 1);
        $this->assertEquals(3, $nextRoll);

        // Test for new class
        $nextRoll = Student::getNextRollNumber(2, 1);
        $this->assertEquals(1, $nextRoll);
    }

    /**
     * Test bulk promote students
     */
    public function testBulkPromote(): void
    {
        // Create test students
        $student1 = Student::create([
            'admission_number' => 'BULK001',
            'first_name' => 'Student',
            'last_name' => 'One',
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
            'first_name' => 'Student',
            'last_name' => 'Two',
            'date_of_birth' => '2010-01-01',
            'gender' => 'female',
            'class_id' => 1,
            'guardian_name' => 'Guardian',
            'guardian_phone' => '9876543210',
            'admission_date' => '2024-01-15',
            'school_id' => $this->testSchool['id']
        ]);

        $results = Student::bulkPromote([$student1->id, $student2->id], 2, 1);
        
        $this->assertCount(2, $results['success']);
        $this->assertEmpty($results['failed']);
        
        // Verify students were promoted
        $student1 = Student::find($student1->id);
        $student2 = Student::find($student2->id);
        
        $this->assertEquals(2, $student1->class_id);
        $this->assertEquals(2, $student2->class_id);
    }

    /**
     * Test student statistics
     */
    public function testGetStatistics(): void
    {
        // Create students with different statuses and genders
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
        $this->assertEquals(1, $stats['male']); // Only active males
        $this->assertEquals(1, $stats['female']); // Only active females
    }

    /**
     * Test photo URL generation
     */
    public function testGetPhotoUrl(): void
    {
        $student = new Student();
        
        // Test default photo
        $this->assertEquals('/assets/images/default-avatar.svg', $student->getPhotoUrl());
        
        // Test with photo path
        $student->photo_path = 'students/photos/test.jpg';
        $this->assertEquals('/uploads/students/photos/test.jpg', $student->getPhotoUrl());
    }

    /**
     * Test document and photo paths
     */
    public function testGetDocumentAndPhotoPaths(): void
    {
        $student = new Student();
        $student->id = 123;
        
        $this->assertEquals('students/123/documents', $student->getDocumentsPath());
        $this->assertEquals('students/123/photos', $student->getPhotosPath());
    }

    /**
     * Test export data functionality
     */
    public function testExportData(): void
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

        $data = Student::exportData(['school_id' => $this->testSchool['id']]);
        
        $this->assertNotEmpty($data);
        $this->assertArrayHasKey('admission_number', $data[0]);
        $this->assertArrayHasKey('first_name', $data[0]);
        $this->assertArrayHasKey('last_name', $data[0]);
        $this->assertArrayHasKey('full_name', $data[0]);
    }
}