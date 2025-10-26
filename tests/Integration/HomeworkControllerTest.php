<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Controllers\HomeworkController;
use App\Models\Homework;

/**
 * Homework Controller Integration Tests
 */
class HomeworkControllerTest extends TestCase
{
    private $school;
    private $teacher;
    private $student;
    private $parent;
    private $class;
    private $subject;
    private $controller;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->school = $this->createTestSchool();
        
        $this->teacher = $this->createTestUser([
            'role' => 'teacher',
            'school_id' => $this->school['id']
        ]);
        
        $this->student = $this->createTestUser([
            'role' => 'student',
            'school_id' => $this->school['id']
        ]);
        
        $this->parent = $this->createTestUser([
            'role' => 'parent',
            'school_id' => $this->school['id']
        ]);
        
        // Create class
        $this->class = [
            'id' => $this->db->insert('classes', [
                'name' => 'Class 10A',
                'grade_level' => 10,
                'school_id' => $this->school['id']
            ])
        ];
        
        // Create subject
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS subjects (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                code VARCHAR(20) NOT NULL,
                class_id INT NOT NULL,
                teacher_id INT,
                school_id INT NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $this->subject = [
            'id' => $this->db->insert('subjects', [
                'name' => 'Mathematics',
                'code' => 'MATH',
                'class_id' => $this->class['id'],
                'teacher_id' => $this->teacher['id'],
                'school_id' => $this->school['id']
            ])
        ];
        
        // Create homework table
        $this->db->execute("
            CREATE TABLE IF NOT EXISTS homework (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(200) NOT NULL,
                description TEXT,
                class_id INT NOT NULL,
                subject_id INT NOT NULL,
                teacher_id INT NOT NULL,
                due_date DATE NOT NULL,
                attachment_path VARCHAR(255),
                school_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        
        // Create student record
        $this->studentRecord = $this->createTestStudent([
            'user_id' => $this->student['id'],
            'class_id' => $this->class['id'],
            'school_id' => $this->school['id'],
            'guardian_email' => $this->parent['email']
        ]);
        
        $this->controller = new HomeworkController();
    }

    public function testHomeworkCreationByTeacher()
    {
        // Mock authentication
        $_SESSION['user_id'] = $this->teacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Mock POST data
        $_POST = [
            'title' => 'Algebra Practice',
            'description' => 'Complete exercises 1-10 from chapter 5',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days'))
        ];
        
        // Capture output
        ob_start();
        
        try {
            $this->controller->store();
        } catch (\Exception $e) {
            // Expected redirect exception
            $this->assertStringContains('homework/', $e->getMessage());
        }
        
        ob_end_clean();
        
        // Verify homework was created
        $homework = Homework::where('title', 'Algebra Practice')->first();
        $this->assertNotNull($homework);
        $this->assertEquals($this->teacher['id'], $homework['teacher_id']);
        $this->assertEquals($this->school['id'], $homework['school_id']);
    }

    public function testHomeworkCreationValidation()
    {
        // Mock authentication
        $_SESSION['user_id'] = $this->teacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Mock invalid POST data (missing required fields)
        $_POST = [
            'title' => '', // Empty title
            'description' => 'Test description',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id']
            // Missing due_date
        ];
        
        // Capture output
        ob_start();
        
        try {
            $this->controller->store();
        } catch (\Exception $e) {
            // Expected redirect exception due to validation failure
            $this->assertStringContains('homework/create', $e->getMessage());
        }
        
        ob_end_clean();
        
        // Verify homework was not created
        $homework = Homework::where('description', 'Test description')->first();
        $this->assertNull($homework);
    }

    public function testHomeworkViewByTeacher()
    {
        // Create homework
        $homeworkData = [
            'title' => 'Test Homework',
            'description' => 'Test description',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Mock authentication
        $_SESSION['user_id'] = $this->teacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Capture output
        ob_start();
        $this->controller->show($homework->id);
        $output = ob_get_clean();
        
        // Verify output contains homework details
        $this->assertStringContains('Test Homework', $output);
        $this->assertStringContains('Test description', $output);
    }

    public function testHomeworkViewByStudent()
    {
        // Create homework
        $homeworkData = [
            'title' => 'Student Homework',
            'description' => 'Homework for students',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Mock authentication as student
        $_SESSION['user_id'] = $this->student['id'];
        $_SESSION['user_role'] = 'student';
        
        // Capture output
        ob_start();
        $this->controller->show($homework->id);
        $output = ob_get_clean();
        
        // Verify student can view homework for their class
        $this->assertStringContains('Student Homework', $output);
    }

    public function testHomeworkViewByParent()
    {
        // Create homework
        $homeworkData = [
            'title' => 'Parent View Homework',
            'description' => 'Homework visible to parents',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Mock authentication as parent
        $_SESSION['user_id'] = $this->parent['id'];
        $_SESSION['user_role'] = 'parent';
        
        // Capture output
        ob_start();
        $this->controller->show($homework->id);
        $output = ob_get_clean();
        
        // Verify parent can view homework for their child's class
        $this->assertStringContains('Parent View Homework', $output);
    }

    public function testHomeworkEditByTeacher()
    {
        // Create homework
        $homeworkData = [
            'title' => 'Original Title',
            'description' => 'Original description',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Mock authentication
        $_SESSION['user_id'] = $this->teacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Mock POST data for update
        $_POST = [
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'due_date' => date('Y-m-d', strtotime('+10 days'))
        ];
        
        // Capture output
        ob_start();
        
        try {
            $this->controller->update($homework->id);
        } catch (\Exception $e) {
            // Expected redirect exception
            $this->assertStringContains('homework/', $e->getMessage());
        }
        
        ob_end_clean();
        
        // Verify homework was updated
        $updatedHomework = Homework::find($homework->id);
        $this->assertEquals('Updated Title', $updatedHomework['title']);
        $this->assertEquals('Updated description', $updatedHomework['description']);
    }

    public function testHomeworkEditPermissions()
    {
        // Create homework by teacher
        $homeworkData = [
            'title' => 'Teacher Homework',
            'description' => 'Created by teacher',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Create another teacher
        $otherTeacher = $this->createTestUser([
            'role' => 'teacher',
            'school_id' => $this->school['id']
        ]);
        
        // Mock authentication as other teacher
        $_SESSION['user_id'] = $otherTeacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Mock POST data for update
        $_POST = [
            'title' => 'Unauthorized Update',
            'description' => 'Should not work',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'due_date' => date('Y-m-d', strtotime('+10 days'))
        ];
        
        // Capture output
        ob_start();
        
        try {
            $this->controller->update($homework->id);
        } catch (\Exception $e) {
            // Expected redirect exception due to permission denial
            $this->assertStringContains('homework', $e->getMessage());
        }
        
        ob_end_clean();
        
        // Verify homework was not updated
        $unchangedHomework = Homework::find($homework->id);
        $this->assertEquals('Teacher Homework', $unchangedHomework['title']);
    }

    public function testHomeworkDeletion()
    {
        // Create homework
        $homeworkData = [
            'title' => 'To Be Deleted',
            'description' => 'This will be deleted',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Mock authentication
        $_SESSION['user_id'] = $this->teacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Mock AJAX request
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        
        // Capture output
        ob_start();
        $this->controller->delete($homework->id);
        $output = ob_get_clean();
        
        // Verify JSON response
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        
        // Verify homework was deleted
        $deletedHomework = Homework::find($homework->id);
        $this->assertNull($deletedHomework);
    }

    public function testHomeworkDashboardFiltering()
    {
        // Create multiple homework assignments
        $homeworkData = [
            [
                'title' => 'Math Homework',
                'description' => 'Mathematics assignment',
                'class_id' => $this->class['id'],
                'subject_id' => $this->subject['id'],
                'teacher_id' => $this->teacher['id'],
                'due_date' => date('Y-m-d', strtotime('+3 days')),
                'school_id' => $this->school['id']
            ],
            [
                'title' => 'Science Homework',
                'description' => 'Science assignment',
                'class_id' => $this->class['id'],
                'subject_id' => $this->subject['id'],
                'teacher_id' => $this->teacher['id'],
                'due_date' => date('Y-m-d', strtotime('+5 days')),
                'school_id' => $this->school['id']
            ]
        ];

        foreach ($homeworkData as $data) {
            $homework = new Homework($this->db);
            $homework->fill($data);
            $homework->save();
        }
        
        // Mock authentication
        $_SESSION['user_id'] = $this->teacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Mock GET parameters for search
        $_GET = [
            'search' => 'Math',
            'class_id' => $this->class['id']
        ];
        
        // Capture output
        ob_start();
        $this->controller->index();
        $output = ob_get_clean();
        
        // Verify filtered results
        $this->assertStringContains('Math Homework', $output);
        $this->assertStringNotContains('Science Homework', $output);
    }

    public function testStudentHomeworkView()
    {
        // Create homework for student's class
        $homeworkData = [
            'title' => 'Student Assignment',
            'description' => 'Assignment for students',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Mock authentication as student
        $_SESSION['user_id'] = $this->student['id'];
        $_SESSION['user_role'] = 'student';
        
        // Capture output
        ob_start();
        $this->controller->studentView();
        $output = ob_get_clean();
        
        // Verify student can see their homework
        $this->assertStringContains('Student Assignment', $output);
        $this->assertStringContains('My Homework', $output);
    }

    public function testParentHomeworkView()
    {
        // Create homework for child's class
        $homeworkData = [
            'title' => 'Child Assignment',
            'description' => 'Assignment for child',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Mock authentication as parent
        $_SESSION['user_id'] = $this->parent['id'];
        $_SESSION['user_role'] = 'parent';
        
        // Capture output
        ob_start();
        $this->controller->studentView();
        $output = ob_get_clean();
        
        // Verify parent can see their child's homework
        $this->assertStringContains('Child Assignment', $output);
        $this->assertStringContains('Children\'s Homework', $output);
    }

    public function testUnauthorizedAccess()
    {
        // Create homework
        $homeworkData = [
            'title' => 'Restricted Homework',
            'description' => 'Should not be accessible',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();
        
        // Try to access without authentication
        unset($_SESSION['user_id']);
        unset($_SESSION['user_role']);
        
        // Capture output
        ob_start();
        
        try {
            $this->controller->show($homework->id);
        } catch (\Exception $e) {
            // Expected redirect to login
            $this->assertStringContains('login', $e->getMessage());
        }
        
        ob_end_clean();
    }

    public function testFileUploadValidation()
    {
        // Mock authentication
        $_SESSION['user_id'] = $this->teacher['id'];
        $_SESSION['user_role'] = 'teacher';
        
        // Mock POST data
        $_POST = [
            'title' => 'Homework with File',
            'description' => 'Has attachment',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days'))
        ];
        
        // Mock invalid file upload (wrong type)
        $_FILES = [
            'attachment' => [
                'name' => 'test.exe',
                'type' => 'application/x-executable',
                'tmp_name' => '/tmp/test',
                'error' => UPLOAD_ERR_OK,
                'size' => 1024
            ]
        ];
        
        // Capture output
        ob_start();
        
        try {
            $this->controller->store();
        } catch (\Exception $e) {
            // Expected redirect due to file validation failure
            $this->assertStringContains('homework/create', $e->getMessage());
        }
        
        ob_end_clean();
        
        // Verify homework was not created due to invalid file
        $homework = Homework::where('title', 'Homework with File')->first();
        $this->assertNull($homework);
    }

    protected function tearDown(): void
    {
        // Clean up session
        unset($_SESSION['user_id']);
        unset($_SESSION['user_role']);
        unset($_POST);
        unset($_GET);
        unset($_FILES);
        unset($_SERVER['HTTP_X_REQUESTED_WITH']);
        
        parent::tearDown();
    }
}