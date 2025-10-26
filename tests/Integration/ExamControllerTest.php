<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Controllers\ExamController;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\Subject;
use App\Core\Session;

/**
 * ExamControllerTest
 * Integration tests for ExamController functionality
 */
class ExamControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createExamTables();
        $this->setupSession();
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

    /**
     * Setup session for testing
     */
    protected function setupSession(): void
    {
        $school = $this->createTestSchool();
        $user = $this->createTestUser(['role' => 'admin', 'school_id' => $school['id']]);
        
        Session::set('user_id', $user['id']);
        Session::set('school_id', $school['id']);
        Session::set('role', 'admin');
    }

    public function testExamCreationWorkflow(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);

        // Test exam creation
        $examData = [
            'name' => 'Mid Term Exam 2024',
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

        // Verify exam was created
        $createdExam = Exam::find($exam->id);
        $this->assertNotNull($createdExam);
        $this->assertEquals('Mid Term Exam 2024', $createdExam->name);
        $this->assertEquals('mid_term', $createdExam->exam_type);
    }

    public function testMarksEntryWorkflow(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $student = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Test marks entry
        $marksData = [
            $student['id'] => [
                'obtained' => 85,
                'max' => 100,
                'school_id' => $school['id']
            ]
        ];

        // Simulate marks entry
        $result = new ExamResult($this->db);
        $result->fill([
            'exam_id' => $exam['id'],
            'student_id' => $student['id'],
            'subject_id' => $subject['id'],
            'marks_obtained' => $marksData[$student['id']]['obtained'],
            'max_marks' => $marksData[$student['id']]['max'],
            'school_id' => $school['id']
        ]);
        
        $result->calculateGrade();
        $this->assertTrue($result->save());

        // Verify marks were saved
        $savedResult = ExamResult::where('exam_id', '=', $exam['id'])
                                ->where('student_id', '=', $student['id'])
                                ->where('subject_id', '=', $subject['id'])
                                ->first();
        
        $this->assertNotNull($savedResult);
        $this->assertEquals(85, $savedResult['marks_obtained']);
        $this->assertEquals('A', $savedResult['grade']);
    }

    public function testConflictDetection(): void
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

        // Test conflict detection for overlapping exam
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
        $this->assertEquals('date_overlap', $conflicts[0]['conflict_type']);
    }

    public function testExamStatisticsGeneration(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create students with varying performance
        $students = [];
        $marks = [95, 85, 75, 65, 45, 25]; // Mix of passing and failing grades
        
        for ($i = 0; $i < count($marks); $i++) {
            $student = $this->createTestStudent([
                'first_name' => 'Student' . ($i + 1),
                'class_id' => $class['id'],
                'school_id' => $school['id']
            ]);
            $students[] = $student;

            // Create exam result
            $result = new ExamResult($this->db);
            $result->fill([
                'exam_id' => $exam['id'],
                'student_id' => $student['id'],
                'subject_id' => $subject['id'],
                'marks_obtained' => $marks[$i],
                'max_marks' => 100,
                'school_id' => $school['id']
            ]);
            $result->calculateGrade();
            $result->save();
        }

        // Test statistics generation
        $examModel = Exam::find($exam['id']);
        $statistics = $examModel->getStatistics();

        $this->assertEquals(6, $statistics['total_students']);
        $this->assertEquals(6, $statistics['appeared_students']);
        $this->assertEquals(4, $statistics['passed_students']); // 95, 85, 75, 65, 45 (assuming 35% passing)
        $this->assertEquals(2, $statistics['failed_students']); // 25
        $this->assertEquals(95.0, $statistics['highest_percentage']);
        $this->assertEquals(25.0, $statistics['lowest_percentage']);
    }

    public function testRankingCalculation(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create students with specific scores for ranking
        $studentsData = [
            ['name' => 'Alice', 'marks' => 95],   // Rank 1
            ['name' => 'Bob', 'marks' => 85],     // Rank 2
            ['name' => 'Charlie', 'marks' => 85], // Rank 2 (tie)
            ['name' => 'David', 'marks' => 75],   // Rank 4
        ];

        foreach ($studentsData as $studentData) {
            $student = $this->createTestStudent([
                'first_name' => $studentData['name'],
                'class_id' => $class['id'],
                'school_id' => $school['id']
            ]);

            $result = new ExamResult($this->db);
            $result->fill([
                'exam_id' => $exam['id'],
                'student_id' => $student['id'],
                'subject_id' => $subject['id'],
                'marks_obtained' => $studentData['marks'],
                'max_marks' => 100,
                'school_id' => $school['id']
            ]);
            $result->save();
        }

        // Test ranking calculation
        $rankings = ExamResult::getClassRankings($exam['id'], $class['id']);
        
        $this->assertCount(4, $rankings);
        
        // Check first rank
        $this->assertEquals(1, $rankings[0]['rank']);
        $this->assertEquals(95.0, $rankings[0]['percentage']);
        
        // Check tied second ranks
        $this->assertEquals(2, $rankings[1]['rank']);
        $this->assertEquals(85.0, $rankings[1]['percentage']);
        $this->assertEquals(2, $rankings[2]['rank']);
        $this->assertEquals(85.0, $rankings[2]['percentage']);
        
        // Check fourth rank (after tie)
        $this->assertEquals(4, $rankings[3]['rank']);
        $this->assertEquals(75.0, $rankings[3]['percentage']);
    }

    public function testExamPublishing(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Initially exam should not be published
        $examModel = Exam::find($exam['id']);
        $this->assertFalse($examModel->isPublished());

        // Publish exam
        $examModel->is_published = true;
        $examModel->save();

        // Verify exam is published
        $publishedExam = Exam::find($exam['id']);
        $this->assertTrue($publishedExam->isPublished());
    }

    public function testBatchMarksEntry(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create multiple students
        $students = [];
        for ($i = 1; $i <= 5; $i++) {
            $students[] = $this->createTestStudent([
                'first_name' => 'Student' . $i,
                'class_id' => $class['id'],
                'school_id' => $school['id']
            ]);
        }

        // Batch marks entry
        $marksData = [];
        foreach ($students as $index => $student) {
            $marksData[$student['id']] = [
                'obtained' => 70 + ($index * 5), // Varying marks
                'max' => 100,
                'school_id' => $school['id']
            ];
        }

        // Simulate batch entry
        foreach ($marksData as $studentId => $marks) {
            $result = new ExamResult($this->db);
            $result->fill([
                'exam_id' => $exam['id'],
                'student_id' => $studentId,
                'subject_id' => $subject['id'],
                'marks_obtained' => $marks['obtained'],
                'max_marks' => $marks['max'],
                'school_id' => $school['id']
            ]);
            $result->calculateGrade();
            $result->save();
        }

        // Verify all marks were saved
        $results = ExamResult::where('exam_id', '=', $exam['id'])->get();
        $this->assertCount(5, $results);

        // Verify grades were calculated
        foreach ($results as $resultData) {
            $result = new ExamResult($this->db);
            $result = $result->newFromBuilder($resultData);
            $this->assertNotEmpty($result->grade);
        }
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