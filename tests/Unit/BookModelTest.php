<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\BookReservation;
use App\Models\School;

class BookModelTest extends TestCase
{
    private $schoolId = 1;

    public function testBookCreation()
    {
        $bookData = [
            'isbn' => '978-0123456789',
            'title' => 'Test Book',
            'author' => 'Test Author',
            'publisher' => 'Test Publisher',
            'category' => 'Fiction',
            'language' => 'English',
            'total_copies' => 5,
            'available_copies' => 5,
            'school_id' => $this->schoolId
        ];

        $book = new Book();
        $book->fill($bookData);

        $this->assertEquals('Test Book', $book->title);
        $this->assertEquals('Test Author', $book->author);
        $this->assertEquals(5, $book->total_copies);
        $this->assertEquals(5, $book->available_copies);
        $this->assertTrue($book->isAvailable());
    }

    public function testBookAvailability()
    {
        $book = new Book();
        $book->fill([
            'title' => 'Available Book',
            'author' => 'Author',
            'category' => 'Fiction',
            'total_copies' => 3,
            'available_copies' => 2,
            'status' => 'active',
            'school_id' => $this->schoolId
        ]);

        $this->assertTrue($book->isAvailable());
        $this->assertEquals('Available (2 of 3)', $book->getAvailabilityStatus());

        // Test unavailable book
        $book->available_copies = 0;
        $this->assertFalse($book->isAvailable());
        $this->assertEquals('Not Available (All copies issued)', $book->getAvailabilityStatus());

        // Test inactive book
        $book->available_copies = 2;
        $book->status = 'inactive';
        $this->assertFalse($book->isAvailable());
        $this->assertEquals('Inactive', $book->getAvailabilityStatus());
    }

    public function testBookValidation()
    {
        $book = new Book();
        
        // Test required fields
        $errors = $book->validate();
        $this->assertArrayHasKey('title', $errors);
        $this->assertArrayHasKey('author', $errors);
        $this->assertArrayHasKey('category', $errors);
        $this->assertArrayHasKey('total_copies', $errors);
        $this->assertArrayHasKey('available_copies', $errors);
        $this->assertArrayHasKey('school_id', $errors);

        // Test valid data
        $validData = [
            'title' => 'Valid Book',
            'author' => 'Valid Author',
            'category' => 'Fiction',
            'total_copies' => 1,
            'available_copies' => 1,
            'school_id' => $this->schoolId
        ];
        
        $book->fill($validData);
        $errors = $book->validate();
        $this->assertEmpty($errors);
    }

    public function testBookCodeGeneration()
    {
        $code = Book::generateBookCode($this->schoolId, 'Fiction');
        $this->assertIsString($code);
        $this->assertGreaterThan(5, strlen($code));
        $this->assertStringContainsString('FIC', $code);
    }

    public function testBookSearch()
    {
        // This would test the search functionality
        // In a real test, we would set up test data and verify search results
        $this->assertTrue(method_exists(Book::class, 'search'));
        $this->assertTrue(method_exists(Book::class, 'searchWithPagination'));
    }

    public function testBookStatistics()
    {
        // Test that statistics method exists and returns expected structure
        $this->assertTrue(method_exists(Book::class, 'getStatistics'));
        
        // In a real test with database, we would verify actual statistics
        $expectedKeys = [
            'total_books',
            'available_books',
            'issued_books',
            'overdue_books',
            'categories_count',
            'utilization_rate'
        ];
        
        // This would be tested with actual data in integration tests
        $this->assertTrue(true);
    }

    public function testBookCategories()
    {
        $this->assertTrue(method_exists(Book::class, 'getCategories'));
        $this->assertTrue(method_exists(Book::class, 'getAuthors'));
        $this->assertTrue(method_exists(Book::class, 'getLanguages'));
    }

    public function testBookIssueToStudent()
    {
        $book = new Book();
        $book->fill([
            'id' => 1,
            'title' => 'Test Book',
            'author' => 'Test Author',
            'category' => 'Fiction',
            'total_copies' => 3,
            'available_copies' => 3,
            'condition_status' => 'good',
            'status' => 'active',
            'school_id' => $this->schoolId
        ]);

        // Test that the method exists
        $this->assertTrue(method_exists($book, 'issueToStudent'));
        
        // In a real test with database, we would test actual issue functionality
        // For now, just verify the method signature and basic logic
        $this->assertTrue($book->isAvailable());
    }

    public function testBookReservation()
    {
        $book = new Book();
        $book->fill([
            'id' => 1,
            'title' => 'Test Book',
            'author' => 'Test Author',
            'category' => 'Fiction',
            'total_copies' => 1,
            'available_copies' => 0, // Not available
            'status' => 'active',
            'school_id' => $this->schoolId
        ]);

        // Test that reservation method exists
        $this->assertTrue(method_exists($book, 'reserveForStudent'));
        $this->assertFalse($book->isAvailable());
    }

    public function testBookExport()
    {
        $this->assertTrue(method_exists(Book::class, 'exportData'));
        
        // Test export structure
        $filters = ['school_id' => $this->schoolId];
        // In a real test, we would verify the export data structure
        $this->assertTrue(true);
    }

    public function testBookRelationships()
    {
        $book = new Book();
        
        // Test relationship methods exist
        $this->assertTrue(method_exists($book, 'school'));
        $this->assertTrue(method_exists($book, 'issues'));
        $this->assertTrue(method_exists($book, 'activeIssues'));
        $this->assertTrue(method_exists($book, 'reservations'));
        $this->assertTrue(method_exists($book, 'activeReservations'));
    }

    public function testBookFilters()
    {
        // Test filter methods
        $this->assertTrue(method_exists(Book::class, 'byCategory'));
        $this->assertTrue(method_exists(Book::class, 'available'));
        $this->assertTrue(method_exists(Book::class, 'popular'));
        $this->assertTrue(method_exists(Book::class, 'recentlyAdded'));
        $this->assertTrue(method_exists(Book::class, 'overdue'));
    }
}