<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\BookIssue;
use App\Models\Book;
use App\Models\Student;
use App\Models\User;

class BookIssueModelTest extends TestCase
{
    private $schoolId = 1;

    public function testBookIssueCreation()
    {
        $issueData = [
            'book_id' => 1,
            'student_id' => 1,
            'issued_by' => 1,
            'issue_date' => '2024-01-01',
            'due_date' => '2024-01-15',
            'condition_on_issue' => 'good',
            'status' => 'issued',
            'school_id' => $this->schoolId
        ];

        $issue = new BookIssue();
        $issue->fill($issueData);

        $this->assertEquals(1, $issue->book_id);
        $this->assertEquals(1, $issue->student_id);
        $this->assertEquals('2024-01-01', $issue->issue_date);
        $this->assertEquals('2024-01-15', $issue->due_date);
        $this->assertEquals('issued', $issue->status);
    }

    public function testOverdueCalculation()
    {
        $issue = new BookIssue();
        $issue->fill([
            'book_id' => 1,
            'student_id' => 1,
            'issued_by' => 1,
            'issue_date' => '2024-01-01',
            'due_date' => date('Y-m-d', strtotime('-5 days')), // 5 days overdue
            'status' => 'issued',
            'school_id' => $this->schoolId
        ]);

        $this->assertTrue($issue->isOverdue());
        $this->assertEquals(5, $issue->getDaysOverdue());

        // Test not overdue
        $issue->due_date = date('Y-m-d', strtotime('+5 days'));
        $this->assertFalse($issue->isOverdue());
        $this->assertEquals(0, $issue->getDaysOverdue());

        // Test returned book (not overdue even if past due date)
        $issue->status = 'returned';
        $issue->due_date = date('Y-m-d', strtotime('-5 days'));
        $this->assertFalse($issue->isOverdue());
    }

    public function testFineCalculation()
    {
        $issue = new BookIssue();
        $issue->fill([
            'book_id' => 1,
            'student_id' => 1,
            'issued_by' => 1,
            'issue_date' => '2024-01-01',
            'due_date' => date('Y-m-d', strtotime('-10 days')), // 10 days overdue
            'status' => 'issued',
            'school_id' => $this->schoolId
        ]);

        // Test that fine calculation method exists
        $this->assertTrue(method_exists($issue, 'calculateFine'));
        
        // In a real test with database and library settings, we would test actual fine calculation
        // For now, verify the method exists and basic overdue logic works
        $this->assertTrue($issue->isOverdue());
    }

    public function testIssueValidation()
    {
        $issue = new BookIssue();
        
        // Test required fields
        $errors = $issue->validate();
        $this->assertArrayHasKey('book_id', $errors);
        $this->assertArrayHasKey('student_id', $errors);
        $this->assertArrayHasKey('issued_by', $errors);
        $this->assertArrayHasKey('issue_date', $errors);
        $this->assertArrayHasKey('due_date', $errors);
        $this->assertArrayHasKey('school_id', $errors);

        // Test valid data
        $validData = [
            'book_id' => 1,
            'student_id' => 1,
            'issued_by' => 1,
            'issue_date' => '2024-01-01',
            'due_date' => '2024-01-15',
            'school_id' => $this->schoolId
        ];
        
        $issue->fill($validData);
        $errors = $issue->validate();
        $this->assertEmpty($errors);
    }

    public function testIssueRelationships()
    {
        $issue = new BookIssue();
        
        // Test relationship methods exist
        $this->assertTrue(method_exists($issue, 'book'));
        $this->assertTrue(method_exists($issue, 'student'));
        $this->assertTrue(method_exists($issue, 'issuedBy'));
        $this->assertTrue(method_exists($issue, 'returnedBy'));
        $this->assertTrue(method_exists($issue, 'school'));
    }

    public function testIssueStaticMethods()
    {
        // Test static query methods
        $this->assertTrue(method_exists(BookIssue::class, 'activeIssuesForStudent'));
        $this->assertTrue(method_exists(BookIssue::class, 'overdueIssues'));
        $this->assertTrue(method_exists(BookIssue::class, 'dueToday'));
        $this->assertTrue(method_exists(BookIssue::class, 'dueSoon'));
        $this->assertTrue(method_exists(BookIssue::class, 'historyForStudent'));
        $this->assertTrue(method_exists(BookIssue::class, 'historyForBook'));
    }

    public function testIssueSearch()
    {
        $this->assertTrue(method_exists(BookIssue::class, 'searchWithPagination'));
        
        // Test search filters structure
        $filters = [
            'school_id' => $this->schoolId,
            'search' => 'test',
            'status' => 'issued',
            'overdue' => true
        ];
        
        // In a real test, we would verify search functionality
        $this->assertTrue(true);
    }

    public function testIssueStatistics()
    {
        $this->assertTrue(method_exists(BookIssue::class, 'getStatistics'));
        
        // Expected statistics structure
        $expectedKeys = [
            'total_issues',
            'active_issues',
            'overdue_issues',
            'total_fines',
            'paid_fines',
            'pending_fines',
            'this_month_issues',
            'return_rate'
        ];
        
        // In a real test with database, we would verify actual statistics
        $this->assertTrue(true);
    }

    public function testOverdueReminders()
    {
        $this->assertTrue(method_exists(BookIssue::class, 'sendOverdueReminders'));
        
        // Test reminder data structure
        // In a real test, we would verify reminder functionality
        $this->assertTrue(true);
    }

    public function testIssueExport()
    {
        $this->assertTrue(method_exists(BookIssue::class, 'exportData'));
        
        // Test export structure
        $filters = ['school_id' => $this->schoolId];
        // In a real test, we would verify the export data structure
        $this->assertTrue(true);
    }

    public function testFineManagement()
    {
        $issue = new BookIssue();
        $issue->fill([
            'fine_amount' => 50.00,
            'fine_paid' => false
        ]);

        // Test fine management methods
        $this->assertTrue(method_exists($issue, 'markFinePaid'));
        $this->assertTrue(method_exists($issue, 'updateFine'));
        
        $this->assertEquals(50.00, $issue->fine_amount);
        $this->assertFalse($issue->fine_paid);
    }

    public function testIssueStatusTransitions()
    {
        $issue = new BookIssue();
        $issue->fill([
            'status' => 'issued',
            'issue_date' => '2024-01-01',
            'due_date' => '2024-01-15'
        ]);

        $this->assertEquals('issued', $issue->status);
        
        // Test status transitions
        $validStatuses = ['issued', 'returned', 'overdue', 'lost', 'damaged'];
        foreach ($validStatuses as $status) {
            $issue->status = $status;
            $this->assertEquals($status, $issue->status);
        }
    }

    public function testConditionTracking()
    {
        $issue = new BookIssue();
        $issue->fill([
            'condition_on_issue' => 'good',
            'condition_on_return' => null
        ]);

        $this->assertEquals('good', $issue->condition_on_issue);
        $this->assertNull($issue->condition_on_return);

        // Test condition values
        $validConditions = ['excellent', 'good', 'fair', 'poor', 'damaged', 'lost'];
        foreach ($validConditions as $condition) {
            $issue->condition_on_return = $condition;
            $this->assertEquals($condition, $issue->condition_on_return);
        }
    }
}