<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\Subject;

/**
 * ExamResultModelTest
 * Tests for ExamResult model functionality
 */
class ExamResultModelTest extends TestCase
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

    public function testExamResultCreation(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $student = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        $resultData = [
            'exam_id' => $exam['id'],
            'student_id' => $student['id'],
            'subject_id' => $subject['id'],
            'marks_obtained' => 85,
            'max_marks' => 100,
            'school_id' => $school['id']
        ];

        $result = new ExamResult($this->db);
        $result->fill($resultData);
        $this->assertTrue($result->save());

        $this->assertNotNull($result->id);
        $this->assertEquals(85, $result->marks_obtained);
        $this->assertEquals(100, $result->max_marks);
    }

    public function testGradeCalculation(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $student = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Test A+ grade (95%)
        $result = new ExamResult($this->db);
        $result->fill([
            'exam_id' => $exam['id'],
            'student_id' => $student['id'],
            'subject_id' => $subject['id'],
            'marks_obtained' => 95,
            'max_marks' => 100,
            'school_id' => $school['id']
        ]);
        
        $grade = $result->calculateGrade();
        $this->assertEquals('A+', $grade);
        $this->assertEquals('A+', $result->grade);

        // Test F grade (25%)
        $result2 = new ExamResult($this->db);
        $result2->fill([
            'exam_id' => $exam['id'],
            'student_id' => $student['id'],
            'subject_id' => $subject['id'],
            'marks_obtained' => 25,
            'max_marks' => 100,
            'school_id' => $school['id']
        ]);
        
        $grade2 = $result2->calculateGrade();
        $this->assertEquals('F', $grade2);
    }

    public function testPercentageCalculation(): void
    {
        $result = new ExamResult($this->db);
        $result->marks_obtained = 75;
        $result->max_marks = 100;
        
        $this->assertEquals(75.0, $result->getPercentage());

        // Test with zero max marks
        $result->max_marks = 0;
        $this->assertEquals(0.0, $result->getPercentage());
    }

    public function testPassFailStatus(): void
    {
        $result = new ExamResult($this->db);
        
        // Test passing result
        $result->marks_obtained = 45;
        $result->max_marks = 100;
        $this->assertTrue($result->isPassed(40.0));
        
        // Test failing result
        $result->marks_obtained = 35;
        $result->max_marks = 100;
        $this->assertFalse($result->isPassed(40.0));
    }

    public function testGradePoints(): void
    {
        $result = new ExamResult($this->db);
        
        // Test A+ grade points
        $result->grade = 'A+';
        $this->assertEquals(4.0, $result->getGradePoints());
        
        // Test F grade points
        $result->grade = 'F';
        $this->assertEquals(0.0, $result->getGradePoints());
        
        // Test B grade points
        $result->grade = 'B';
        $this->assertEquals(3.0, $result->getGradePoints());
    }

    public function testStudentExamTotal(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $student = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);
        
        // Create subjects
        $subject1 = $this->createTestSubject(['name' => 'Math', 'code' => 'MATH', 'class_id' => $class['id'], 'school_id' => $school['id']]);
        $subject2 = $this->createTestSubject(['name' => 'Science', 'code' => 'SCI', 'class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create results
        $result1 = new ExamResult($this->db);
        $result1->fill([
            'exam_id' => $exam['id'],
            'student_id' => $student['id'],
            'subject_id' => $subject1['id'],
            'marks_obtained' => 85,
            'max_marks' => 100,
            'grade' => 'A',
            'school_id' => $school['id']
        ]);
        $result1->save();

        $result2 = new ExamResult($this->db);
        $result2->fill([
            'exam_id' => $exam['id'],
            'student_id' => $student['id'],
            'subject_id' => $subject2['id'],
            'marks_obtained' => 75,
            'max_marks' => 100,
            'grade' => 'B+',
            'school_id' => $school['id']
        ]);
        $result2->save();

        $total = ExamResult::getStudentExamTotal($student['id'], $exam['id']);
        
        $this->assertEquals(160, $total['total_obtained']);
        $this->assertEquals(200, $total['total_max']);
        $this->assertEquals(80.0, $total['percentage']);
        $this->assertEquals('A', $total['overall_grade']);
        $this->assertCount(2, $total['subjects']);
    }

    public function testClassRankings(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create students with different performance
        $student1 = $this->createTestStudent(['first_name' => 'Alice', 'class_id' => $class['id'], 'school_id' => $school['id']]);
        $student2 = $this->createTestStudent(['first_name' => 'Bob', 'class_id' => $class['id'], 'school_id' => $school['id']]);
        $student3 = $this->createTestStudent(['first_name' => 'Charlie', 'class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create results with different scores
        $results = [
            ['student_id' => $student1['id'], 'marks' => 95], // Rank 1
            ['student_id' => $student2['id'], 'marks' => 85], // Rank 2
            ['student_id' => $student3['id'], 'marks' => 75]  // Rank 3
        ];

        foreach ($results as $resultData) {
            $result = new ExamResult($this->db);
            $result->fill([
                'exam_id' => $exam['id'],
                'student_id' => $resultData['student_id'],
                'subject_id' => $subject['id'],
                'marks_obtained' => $resultData['marks'],
                'max_marks' => 100,
                'school_id' => $school['id']
            ]);
            $result->save();
        }

        $rankings = ExamResult::getClassRankings($exam['id'], $class['id']);
        
        $this->assertCount(3, $rankings);
        $this->assertEquals(1, $rankings[0]['rank']);
        $this->assertEquals(95.0, $rankings[0]['percentage']);
        $this->assertEquals($student1['id'], $rankings[0]['student_id']);
        
        $this->assertEquals(2, $rankings[1]['rank']);
        $this->assertEquals(85.0, $rankings[1]['percentage']);
        
        $this->assertEquals(3, $rankings[2]['rank']);
        $this->assertEquals(75.0, $rankings[2]['percentage']);
    }

    public function testOverallGradeCalculation(): void
    {
        $this->assertEquals('A+', ExamResult::calculateOverallGrade(95));
        $this->assertEquals('A', ExamResult::calculateOverallGrade(85));
        $this->assertEquals('B+', ExamResult::calculateOverallGrade(75));
        $this->assertEquals('B', ExamResult::calculateOverallGrade(65));
        $this->assertEquals('C+', ExamResult::calculateOverallGrade(55));
        $this->assertEquals('C', ExamResult::calculateOverallGrade(45));
        $this->assertEquals('D', ExamResult::calculateOverallGrade(37));
        $this->assertEquals('F', ExamResult::calculateOverallGrade(25));
    }

    public function testExamResultValidation(): void
    {
        $result = new ExamResult($this->db);
        
        // Test with invalid data
        $invalidData = [
            'exam_id' => 999, // Non-existent exam
            'student_id' => 999, // Non-existent student
            'subject_id' => 999, // Non-existent subject
            'marks_obtained' => -5, // Negative marks
            'max_marks' => 0, // Zero max marks
            'school_id' => 999 // Non-existent school
        ];

        $result->fill($invalidData);
        $errors = $result->validate();
        
        $this->assertNotEmpty($errors);
        $this->assertArrayHasKey('marks_obtained', $errors);
        $this->assertArrayHasKey('max_marks', $errors);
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

    /**
     * Helper method to create test exam
     */
    protected function createTestExam(array $attributes = []): array
    {
        $defaultAttributes = [
            'name' => 'Test Exam',
            'exam_type' => 'unit_test',
            'start_date' => '2024-03-01',
            'end_date' => '2024-03-05',
            'max_marks' => 100,
            'passing_marks' => 35,
            'is_published' => false
        ];

        $attributes = array_merge($defaultAttributes, $attributes);
        $id = $this->db->insert('exams', $attributes);
        
        return array_merge($attributes, ['id' => $id]);
    }
}