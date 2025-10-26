<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Homework;
use App\Models\Student;
use App\Models\User;
use App\Models\School;

/**
 * Homework Model Unit Tests
 */
class HomeworkModelTest extends TestCase
{
    private $school;
    private $teacher;
    private $class;
    private $subject;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->school = $this->createTestSchool();
        $this->teacher = $this->createTestUser([
            'role' => 'teacher',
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
    }

    public function testHomeworkCreation()
    {
        $homeworkData = [
            'title' => 'Algebra Practice',
            'description' => 'Complete exercises 1-10 from chapter 5',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $result = $homework->save();

        $this->assertTrue($result);
        $this->assertNotNull($homework->id);
        $this->assertEquals($homeworkData['title'], $homework->title);
        $this->assertEquals($homeworkData['description'], $homework->description);
    }

    public function testHomeworkValidation()
    {
        $homework = new Homework($this->db);
        
        // Test missing required fields
        $errors = $homework->validate();
        $this->assertNotEmpty($errors);
        
        // Test valid data
        $validData = [
            'title' => 'Test Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+1 day')),
            'school_id' => $this->school['id']
        ];
        
        $homework->fill($validData);
        $errors = $homework->validate();
        $this->assertEmpty($errors);
    }

    public function testHomeworkDueDateValidation()
    {
        $homework = new Homework($this->db);
        
        // Test past due date (should fail)
        $pastData = [
            'title' => 'Test Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('-1 day')), // Yesterday
            'school_id' => $this->school['id']
        ];
        
        $homework->fill($pastData);
        $errors = $homework->validate();
        $this->assertNotEmpty($errors);
        
        // Test future due date (should pass)
        $futureData = $pastData;
        $futureData['due_date'] = date('Y-m-d', strtotime('+1 day'));
        
        $homework->fill($futureData);
        $errors = $homework->validate();
        $this->assertEmpty($errors);
    }

    public function testIsOverdue()
    {
        $homework = new Homework($this->db);
        
        // Test overdue homework
        $homework->due_date = date('Y-m-d', strtotime('-1 day'));
        $this->assertTrue($homework->isOverdue());
        
        // Test future homework
        $homework->due_date = date('Y-m-d', strtotime('+1 day'));
        $this->assertFalse($homework->isOverdue());
        
        // Test today's homework
        $homework->due_date = date('Y-m-d');
        $this->assertFalse($homework->isOverdue());
    }

    public function testGetDaysUntilDue()
    {
        $homework = new Homework($this->db);
        
        // Test homework due tomorrow
        $homework->due_date = date('Y-m-d', strtotime('+1 day'));
        $this->assertEquals(1, $homework->getDaysUntilDue());
        
        // Test homework due in 7 days
        $homework->due_date = date('Y-m-d', strtotime('+7 days'));
        $this->assertEquals(7, $homework->getDaysUntilDue());
        
        // Test overdue homework
        $homework->due_date = date('Y-m-d', strtotime('-2 days'));
        $this->assertEquals(-2, $homework->getDaysUntilDue());
    }

    public function testHasAttachment()
    {
        $homework = new Homework($this->db);
        
        // Test without attachment
        $this->assertFalse($homework->hasAttachment());
        
        // Test with attachment
        $homework->attachment_path = 'homework/test.pdf';
        $this->assertTrue($homework->hasAttachment());
        
        // Test with empty attachment path
        $homework->attachment_path = '';
        $this->assertFalse($homework->hasAttachment());
    }

    public function testGetAttachmentFileName()
    {
        $homework = new Homework($this->db);
        
        // Test without attachment
        $this->assertNull($homework->getAttachmentFileName());
        
        // Test with attachment
        $homework->attachment_path = 'homework/school1/test_document.pdf';
        $this->assertEquals('test_document.pdf', $homework->getAttachmentFileName());
    }

    public function testGetAttachmentUrl()
    {
        $homework = new Homework($this->db);
        
        // Test without attachment
        $this->assertNull($homework->getAttachmentUrl());
        
        // Test with attachment
        $homework->attachment_path = 'homework/school1/test.pdf';
        $this->assertEquals('/uploads/homework/school1/test.pdf', $homework->getAttachmentUrl());
    }

    public function testForClass()
    {
        // Create homework for the class
        $homeworkData = [
            'title' => 'Class Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();

        // Test forClass method
        $classHomework = Homework::forClass($this->class['id'], $this->school['id']);
        $this->assertNotEmpty($classHomework);
        $this->assertEquals($homeworkData['title'], $classHomework[0]['title']);
    }

    public function testForSubject()
    {
        // Create homework for the subject
        $homeworkData = [
            'title' => 'Subject Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();

        // Test forSubject method
        $subjectHomework = Homework::forSubject($this->subject['id'], $this->school['id']);
        $this->assertNotEmpty($subjectHomework);
        $this->assertEquals($homeworkData['title'], $subjectHomework[0]['title']);
    }

    public function testByTeacher()
    {
        // Create homework by the teacher
        $homeworkData = [
            'title' => 'Teacher Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($homeworkData);
        $homework->save();

        // Test byTeacher method
        $teacherHomework = Homework::byTeacher($this->teacher['id'], $this->school['id']);
        $this->assertNotEmpty($teacherHomework);
        $this->assertEquals($homeworkData['title'], $teacherHomework[0]['title']);
    }

    public function testGetUpcoming()
    {
        // Create upcoming homework
        $upcomingData = [
            'title' => 'Upcoming Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('+3 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($upcomingData);
        $homework->save();

        // Create far future homework (should not be included)
        $farFutureData = $upcomingData;
        $farFutureData['title'] = 'Far Future Homework';
        $farFutureData['due_date'] = date('Y-m-d', strtotime('+30 days'));

        $homework2 = new Homework($this->db);
        $homework2->fill($farFutureData);
        $homework2->save();

        // Test getUpcoming method (default 7 days)
        $upcomingHomework = Homework::getUpcoming($this->school['id']);
        $this->assertCount(1, $upcomingHomework);
        $this->assertEquals($upcomingData['title'], $upcomingHomework[0]['title']);
    }

    public function testGetOverdue()
    {
        // Create overdue homework
        $overdueData = [
            'title' => 'Overdue Homework',
            'class_id' => $this->class['id'],
            'subject_id' => $this->subject['id'],
            'teacher_id' => $this->teacher['id'],
            'due_date' => date('Y-m-d', strtotime('-2 days')),
            'school_id' => $this->school['id']
        ];

        $homework = new Homework($this->db);
        $homework->fill($overdueData);
        $homework->save();

        // Create future homework (should not be included)
        $futureData = $overdueData;
        $futureData['title'] = 'Future Homework';
        $futureData['due_date'] = date('Y-m-d', strtotime('+2 days'));

        $homework2 = new Homework($this->db);
        $homework2->fill($futureData);
        $homework2->save();

        // Test getOverdue method
        $overdueHomework = Homework::getOverdue($this->school['id']);
        $this->assertCount(1, $overdueHomework);
        $this->assertEquals($overdueData['title'], $overdueHomework[0]['title']);
    }

    public function testGetStatistics()
    {
        // Create various homework assignments
        $homeworkTypes = [
            ['title' => 'Upcoming 1', 'due_date' => date('Y-m-d', strtotime('+3 days'))],
            ['title' => 'Upcoming 2', 'due_date' => date('Y-m-d', strtotime('+5 days'))],
            ['title' => 'Overdue 1', 'due_date' => date('Y-m-d', strtotime('-2 days'))],
            ['title' => 'This Week', 'due_date' => date('Y-m-d', strtotime('+1 day'))]
        ];

        foreach ($homeworkTypes as $hwData) {
            $homeworkData = array_merge([
                'class_id' => $this->class['id'],
                'subject_id' => $this->subject['id'],
                'teacher_id' => $this->teacher['id'],
                'school_id' => $this->school['id']
            ], $hwData);

            $homework = new Homework($this->db);
            $homework->fill($homeworkData);
            $homework->save();
        }

        // Test statistics
        $stats = Homework::getStatistics($this->school['id']);
        
        $this->assertEquals(4, $stats['total']);
        $this->assertEquals(3, $stats['upcoming']); // 3 homework due in next 7 days
        $this->assertEquals(1, $stats['overdue']);
        $this->assertEquals(4, $stats['this_week']); // All created this week
    }

    public function testSearchWithPagination()
    {
        // Create multiple homework assignments
        for ($i = 1; $i <= 5; $i++) {
            $homeworkData = [
                'title' => "Homework {$i}",
                'description' => "Description for homework {$i}",
                'class_id' => $this->class['id'],
                'subject_id' => $this->subject['id'],
                'teacher_id' => $this->teacher['id'],
                'due_date' => date('Y-m-d', strtotime("+{$i} days")),
                'school_id' => $this->school['id']
            ];

            $homework = new Homework($this->db);
            $homework->fill($homeworkData);
            $homework->save();
        }

        // Test pagination
        $filters = ['school_id' => $this->school['id']];
        $result = Homework::searchWithPagination($filters, 3, 1);

        $this->assertEquals(5, $result['total']);
        $this->assertEquals(3, $result['per_page']);
        $this->assertEquals(1, $result['current_page']);
        $this->assertEquals(2, $result['last_page']);
        $this->assertCount(3, $result['data']);

        // Test search filter
        $searchFilters = [
            'school_id' => $this->school['id'],
            'search' => 'Homework 1'
        ];
        $searchResult = Homework::searchWithPagination($searchFilters, 10, 1);
        $this->assertEquals(1, $searchResult['total']);
        $this->assertEquals('Homework 1', $searchResult['data'][0]['title']);
    }

    public function testBulkDelete()
    {
        // Create homework assignments
        $homeworkIds = [];
        for ($i = 1; $i <= 3; $i++) {
            $homeworkData = [
                'title' => "Homework {$i}",
                'class_id' => $this->class['id'],
                'subject_id' => $this->subject['id'],
                'teacher_id' => $this->teacher['id'],
                'due_date' => date('Y-m-d', strtotime("+{$i} days")),
                'school_id' => $this->school['id']
            ];

            $homework = new Homework($this->db);
            $homework->fill($homeworkData);
            $homework->save();
            $homeworkIds[] = $homework->id;
        }

        // Test bulk delete
        $result = Homework::bulkDelete([$homeworkIds[0], $homeworkIds[1]]);
        
        $this->assertCount(2, $result['success']);
        $this->assertEmpty($result['failed']);

        // Verify deletion
        $remaining = Homework::forSchool($this->school['id'])->get();
        $this->assertCount(1, $remaining);
    }

    public function testGetHomeworkPath()
    {
        $homework = new Homework($this->db);
        $homework->school_id = $this->school['id'];
        $homework->class_id = $this->class['id'];

        $expectedPath = 'homework/' . $this->school['id'] . '/' . $this->class['id'];
        $this->assertEquals($expectedPath, $homework->getHomeworkPath());
    }
}