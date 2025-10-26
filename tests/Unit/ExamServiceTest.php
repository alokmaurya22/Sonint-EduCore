<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\ExamService;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\Subject;

/**
 * ExamServiceTest
 * Tests for ExamService functionality
 */
class ExamServiceTest extends TestCase
{
    private ExamService $examService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createExamTables();
        $this->examService = new ExamService($this->db);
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

    public function testCreateExamSuccess(): void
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

        $result = $this->examService->createExam($examData);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('exam', $result);
        $this->assertEquals('Mid Term Exam', $result['exam']['name']);
    }

    public function testCreateExamWithConflicts(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);

        // Create first exam
        $exam1Data = [
            'name' => 'First Exam',
            'exam_type' => 'mid_term',
            'class_id' => $class['id'],
            'start_date' => '2024-03-01',
            'end_date' => '2024-03-05',
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ];
        $this->examService->createExam($exam1Data);

        // Try to create conflicting exam
        $exam2Data = [
            'name' => 'Conflicting Exam',
            'exam_type' => 'final',
            'class_id' => $class['id'],
            'start_date' => '2024-03-03', // Overlaps with first exam
            'end_date' => '2024-03-07',
            'max_marks' => 100,
            'passing_marks' => 35,
            'school_id' => $school['id']
        ];

        $result = $this->examService->createExam($exam2Data);

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('conflicts', $result);
        $this->assertNotEmpty($result['conflicts']);
    }

    public function testGetClassExamSchedule(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);

        // Create multiple exams
        $exams = [
            [
                'name' => 'Unit Test 1',
                'exam_type' => 'unit_test',
                'start_date' => '2024-02-01',
                'end_date' => '2024-02-05'
            ],
            [
                'name' => 'Mid Term',
                'exam_type' => 'mid_term',
                'start_date' => '2024-03-01',
                'end_date' => '2024-03-10'
            ]
        ];

        foreach ($exams as $examData) {
            $examData = array_merge($examData, [
                'class_id' => $class['id'],
                'max_marks' => 100,
                'passing_marks' => 35,
                'school_id' => $school['id']
            ]);
            $this->examService->createExam($examData);
        }

        $schedule = $this->examService->getClassExamSchedule($class['id'], $school['id']);

        $this->assertCount(2, $schedule);
        $this->assertEquals('Unit Test 1', $schedule[0]['name']);
        $this->assertEquals('Mid Term', $schedule[1]['name']);
    }

    public function testInputMarks(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $student = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        $marksData = [
            $student['id'] => [
                'obtained' => 85,
                'max' => 100,
                'school_id' => $school['id']
            ]
        ];

        $result = $this->examService->inputMarks($exam['id'], $subject['id'], $marksData);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('results', $result);
        $this->assertCount(1, $result['results']);
        $this->assertEquals(85, $result['results'][0]['marks_obtained']);
        $this->assertEquals('A', $result['results'][0]['grade']);
    }

    public function testCalculateClassRankings(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create students with different performance
        $studentsData = [
            ['name' => 'Alice', 'marks' => 95],
            ['name' => 'Bob', 'marks' => 85],
            ['name' => 'Charlie', 'marks' => 75]
        ];

        foreach ($studentsData as $studentData) {
            $student = $this->createTestStudent([
                'first_name' => $studentData['name'],
                'class_id' => $class['id'],
                'school_id' => $school['id']
            ]);

            $marksData = [
                $student['id'] => [
                    'obtained' => $studentData['marks'],
                    'max' => 100,
                    'school_id' => $school['id']
                ]
            ];

            $this->examService->inputMarks($exam['id'], $subject['id'], $marksData);
        }

        $result = $this->examService->calculateClassRankings($exam['id']);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('rankings', $result);
        $this->assertCount(3, $result['rankings']);
        
        // Check rankings are in correct order
        $this->assertEquals(1, $result['rankings'][0]['rank']);
        $this->assertEquals(95.0, $result['rankings'][0]['percentage']);
        $this->assertEquals(2, $result['rankings'][1]['rank']);
        $this->assertEquals(85.0, $result['rankings'][1]['percentage']);
        $this->assertEquals(3, $result['rankings'][2]['rank']);
        $this->assertEquals(75.0, $result['rankings'][2]['percentage']);
    }

    public function testGetStudentPerformanceAnalysis(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $student = $this->createTestStudent(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Input marks for the student
        $marksData = [
            $student['id'] => [
                'obtained' => 85,
                'max' => 100,
                'school_id' => $school['id']
            ]
        ];
        $this->examService->inputMarks($exam['id'], $subject['id'], $marksData);

        $result = $this->examService->getStudentPerformanceAnalysis($student['id'], $exam['id']);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('student', $result);
        $this->assertArrayHasKey('exam', $result);
        $this->assertArrayHasKey('performance', $result);
        $this->assertArrayHasKey('rank', $result);
        
        $this->assertEquals(85, $result['performance']['total_obtained']);
        $this->assertEquals(100, $result['performance']['total_max']);
        $this->assertEquals(85.0, $result['performance']['percentage']);
        $this->assertEquals(1, $result['rank']); // Only student, so rank 1
    }

    public function testGetExamAnalytics(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $subject = $this->createTestSubject(['class_id' => $class['id'], 'school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Create students and input marks
        $studentsData = [
            ['name' => 'Alice', 'marks' => 95],
            ['name' => 'Bob', 'marks' => 85],
            ['name' => 'Charlie', 'marks' => 25] // Failing grade
        ];

        foreach ($studentsData as $studentData) {
            $student = $this->createTestStudent([
                'first_name' => $studentData['name'],
                'class_id' => $class['id'],
                'school_id' => $school['id']
            ]);

            $marksData = [
                $student['id'] => [
                    'obtained' => $studentData['marks'],
                    'max' => 100,
                    'school_id' => $school['id']
                ]
            ];

            $this->examService->inputMarks($exam['id'], $subject['id'], $marksData);
        }

        $result = $this->examService->getExamAnalytics($exam['id']);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('statistics', $result);
        $this->assertArrayHasKey('subject_analysis', $result);
        $this->assertArrayHasKey('top_performers', $result);

        // Check statistics
        $stats = $result['statistics'];
        $this->assertEquals(3, $stats['total_students']);
        $this->assertEquals(3, $stats['appeared_students']);
        $this->assertEquals(2, $stats['passed_students']); // 95, 85 pass; 25 fails
        $this->assertEquals(1, $stats['failed_students']);
        $this->assertEquals(95.0, $stats['highest_percentage']);
        $this->assertEquals(25.0, $stats['lowest_percentage']);
    }

    public function testPublishExamResults(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);
        $exam = $this->createTestExam(['class_id' => $class['id'], 'school_id' => $school['id']]);

        // Initially exam should not be published
        $examModel = Exam::find($exam['id']);
        $this->assertFalse($examModel->isPublished());

        // Publish exam results
        $result = $this->examService->publishExamResults($exam['id']);

        $this->assertTrue($result['success']);

        // Verify exam is now published
        $publishedExam = Exam::find($exam['id']);
        $this->assertTrue($publishedExam->isPublished());
    }

    public function testGenerateExamTimetable(): void
    {
        $school = $this->createTestSchool();
        $class = $this->createTestClass(['school_id' => $school['id']]);

        // Create subjects
        $subjects = [
            ['name' => 'Mathematics', 'code' => 'MATH'],
            ['name' => 'Science', 'code' => 'SCI'],
            ['name' => 'English', 'code' => 'ENG']
        ];

        $subjectData = [];
        foreach ($subjects as $subject) {
            $subjectRecord = $this->createTestSubject([
                'name' => $subject['name'],
                'code' => $subject['code'],
                'class_id' => $class['id'],
                'school_id' => $school['id']
            ]);
            $subjectData[] = ['id' => $subjectRecord['id'], 'name' => $subject['name']];
        }

        $timetable = $this->examService->generateExamTimetable(
            $class['id'],
            $school['id'],
            $subjectData,
            '2024-03-01',
            1 // 1 day gap
        );

        $this->assertCount(3, $timetable);
        $this->assertEquals('2024-03-01', $timetable[0]['exam_date']);
        $this->assertEquals('Mathematics', $timetable[0]['subject_name']);
        $this->assertEquals('10:00:00', $timetable[0]['start_time']);
        $this->assertEquals('13:00:00', $timetable[0]['end_time']);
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