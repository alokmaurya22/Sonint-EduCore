<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\Subject;

/**
 * ExamModelTest
 * Tests for Exam model functionality
 */
class ExamModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createExamTables();
    }

    /**
     * Create exam-related tables for testing
     */
    protected function createExamTables(): void
    {
        // Subjects table
        $this->db->execute("
            CREATE TABLE subjects (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                code VARCHAR(20) NOT NULL,
                class_id INT NOT NULL,
                teacher_id INT,
                school_id INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Exams table
        $this->db->execute("
            CREATE TABLE exams (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(200) NOT NULL,
                exam_type ENUM('unit_test', 'mid_term', 'final', 'annual') NOT NULL,
                class_id INT NOT NULL,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                max_marks INT DEFAULT 100,
                passing_marks INT DEFAULT 35,
                school_id INT NOT NULL,
                is_published BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Exam Results table
        $this->db->execute("
            CREATE TABLE exam_results (
                id INT PRIMARY KEY AUTO_INCREMENT,
                exam_id INT NOT NULL,
                student_id INT NOT NULL,
                subject_id INT NOT NULL,
                marks_obtained DECIMAL(5,2) NOT NULL,
                max_marks DECIMAL(5,2) NOT NULL,
                grade VARCHAR(5),
                remarks TEXT,
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
                FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
                UNIQUE KEY unique_exam_student_subject (exam_id, student_id, subject_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function testExamCreation(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);

        $examData = [
            'name' => 'Mid Term Exam',
            'exam_type' => 'mid_term',
            'class_id' => $class['id'],
            'start_date' => '2024-03-01',
            'end_date' => '2024-03-10',
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ];

        $exam = new Exam($this->db);
        $exam->fill($examData);
        $this->assertTrue($exam->save());

        $this->assertNotNull($exam->id);
        $this->assertEquals('Mid Term Exam', $exam->name);
        $this->assertEquals('mid_term', $exam->exam_type);
    }

    public function testExamValidation(): void
    {
        $exam = new Exam($this->db);
        
        // Test with invalid data
        $invalidData = [
            'name' => '', // Required field empty
            'exam_type' => 'invalid_type',
            'class_id' => 999, // Non-existent class
            'start_date' => 'invalid-date',
            'end_date' => '2024-02-01', // End date before start date
            'max_marks' => 0, // Invalid marks
            'passing_marks' => 0,
            'school_id' => 999 // Non-existent school
        ];

        $exam->fill($invalidData);
        $errors = $exam->validate();
        
        $this->assertNotEmpty($errors);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('exam_type', $errors);
    }

    public function testExamConflictDetection(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);

        // Create first exam
        $exam1 = new Exam($this->db);
        $exam1->fill([
            'name' => 'First Exam',
            'exam_type' => 'mid_term',
            'class_id' => $class['id'],
            'start_date' => '2024-03-01',
            'end_date' => '2024-03-05',
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ]);
        $exam1->save();

        // Create conflicting exam
        $exam2 = new Exam($this->db);
        $exam2->fill([
            'name' => 'Conflicting Exam',
            'exam_type' => 'final',
            'class_id' => $class['id'],
            'start_date' => '2024-03-03', // Overlaps with first exam
            'end_date' => '2024-03-07',
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ]);

        $conflicts = $exam2->hasConflicts();
        $this->assertNotEmpty($conflicts);
        $this->assertEquals('First Exam', $conflicts[0]['exam_name']);
    }

    public function testExamStatistics(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create exam
        $exam = new Exam($this->db);
        $exam->fill([
            'name' => 'Test Exam',
            'exam_type' => 'unit_test',
            'class_id' => $class['id'],
            'start_date' => '2024-03-01',
            'end_date' => '2024-03-05',
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ]);
        $exam->save();

        // Create students
        $student1 = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $student2 = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create exam results
        $result1 = new ExamResult($this->db);
        $result1->fill([
            'exam_id' => $exam->id,
            'student_id' => $student1['id'],
            'subject_id' => $subject['id'],
            'marks_obtained' => 85,
            'max_marks' => 100,
            'grade' => 'A',
            'school_id' => $school['id']
        ]);
        $result1->save();

        $result2 = new ExamResult($this->db);
        $result2->fill([
            'exam_id' => $exam->id,
            'student_id' => $student2['id'],
            'subject_id' => $subject['id'],
            'marks_obtained' => 25,
            'max_marks' => 100,
            'grade' => 'F',
            'school_id' => $school['id']
        ]);
        $result2->save();

        $statistics = $exam->getStatistics();
        
        $this->assertEquals(2, $statistics['total_students']);
        $this->assertEquals(2, $statistics['appeared_students']);
        $this->assertEquals(1, $statistics['passed_students']);
        $this->assertEquals(1, $statistics['failed_students']);
        $this->assertEquals(50.0, $statistics['pass_percentage']);
    }

    public function testExamActiveStatus(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);

        // Create active exam (current dates)
        $activeExam = new Exam($this->db);
        $activeExam->fill([
            'name' => 'Active Exam',
            'exam_type' => 'unit_test',
            'class_id' => $class['id'],
            'start_date' => date('Y-m-d', strtotime('-1 day')),
            'end_date' => date('Y-m-d', strtotime('+1 day')),
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ]);
        $activeExam->save();

        // Create inactive exam (future dates)
        $inactiveExam = new Exam($this->db);
        $inactiveExam->fill([
            'name' => 'Future Exam',
            'exam_type' => 'final',
            'class_id' => $class['id'],
            'start_date' => date('Y-m-d', strtotime('+10 days')),
            'end_date' => date('Y-m-d', strtotime('+15 days')),
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ]);
        $inactiveExam->save();

        $this->assertTrue($activeExam->isActive());
        $this->assertFalse($inactiveExam->isActive());
    }

    /**
     * Helper method to create test class
     */
    protected function createTestClass(array $attributes = []): array
    {
        $defaultAttributes = [
            'name' => 'Class 10',
            'grade_level' => 10,
            'is_active' => true
        ];

        $attributes = array_merge($defaultAttributes, $attributes);
        $id = $this->db->insert('classes', $attributes);
        
        return array_merge($attributes, ['id' => $id]);
    }

    /**
     * Helper method to create test subject
     */
    protected function createTestSubject(array $attributes = []): array
    {
        $defaultAttributes = [
            'name' => 'Mathematics',
            'code' => 'MATH',
            'is_active' => true
        ];

        $attributes = array_merge($defaultAttributes, $attributes);
        $id = $this->db->insert('subjects', $attributes);
        
        return array_merge($attributes, ['id' => $id]);
    }
}