<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Book Model
 * Represents library books and catalog management
 */
class Book extends Model
{
    protected $table = 'books';
    
    protected $fillable = [
        'isbn',
        'title',
        'author',
        'publisher',
        'publication_year',
        'category',
        'language',
        'pages',
        'edition',
        'description',
        'location',
        'total_copies',
        'available_copies',
        'price',
        'purchase_date',
        'condition_status',
        'status',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get book's school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get book issues
     */
    public function issues()
    {
        return BookIssue::where('book_id', $this->id);
    }

    /**
     * Get active book issues
     */
    public function activeIssues()
    {
        return BookIssue::where('book_id', $this->id)
                       ->where('status', 'issued');
    }

    /**
     * Get book reservations
     */
    public function reservations()
    {
        return BookReservation::where('book_id', $this->id);
    }

    /**
     * Get active reservations
     */
    public function activeReservations()
    {
        return BookReservation::where('book_id', $this->id)
                             ->where('status', 'active');
    }

    /**
     * Check if book is available for issue
     */
    public function isAvailable(): bool
    {
        return $this->available_copies > 0 && $this->status === 'active';
    }

    /**
     * Get availability status
     */
    public function getAvailabilityStatus(): string
    {
        if ($this->status !== 'active') {
            return ucfirst($this->status);
        }
        
        if ($this->available_copies > 0) {
            return "Available ({$this->available_copies} of {$this->total_copies})";
        }
        
        return "Not Available (All copies issued)";
    }

    /**
     * Search books with advanced filters
     */
    public static function search(string $term, int $schoolId, array $filters = []): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT * FROM {$instance->table} WHERE school_id = ?";
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($term)) {
            $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ? OR publisher LIKE ? OR category LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply filters
        if (!empty($filters['category'])) {
            $sql .= " AND category = ?";
            $bindings[] = $filters['category'];
        }
        
        if (!empty($filters['author'])) {
            $sql .= " AND author LIKE ?";
            $bindings[] = "%{$filters['author']}%";
        }
        
        if (!empty($filters['isbn'])) {
            $sql .= " AND isbn = ?";
            $bindings[] = $filters['isbn'];
        }
        
        if (!empty($filters['language'])) {
            $sql .= " AND language = ?";
            $bindings[] = $filters['language'];
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['availability'])) {
            if ($filters['availability'] === 'available') {
                $sql .= " AND available_copies > 0 AND status = 'active'";
            } elseif ($filters['availability'] === 'unavailable') {
                $sql .= " AND (available_copies = 0 OR status != 'active')";
            }
        }
        
        if (!empty($filters['publication_year_from'])) {
            $sql .= " AND publication_year >= ?";
            $bindings[] = $filters['publication_year_from'];
        }
        
        if (!empty($filters['publication_year_to'])) {
            $sql .= " AND publication_year <= ?";
            $bindings[] = $filters['publication_year_to'];
        }
        
        $sql .= " ORDER BY title ASC LIMIT 100";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Get books with pagination and filters
     */
    public static function searchWithPagination(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $instance = new static();
        $db = $instance->db;
        $schoolId = $filters['school_id'] ?? 0;
        
        // Build base query
        $whereConditions = ["school_id = ?"];
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $whereConditions[] = "(title LIKE ? OR author LIKE ? OR isbn LIKE ? OR publisher LIKE ? OR category LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply other filters
        if (!empty($filters['category'])) {
            $whereConditions[] = "category = ?";
            $bindings[] = $filters['category'];
        }
        
        if (!empty($filters['author'])) {
            $whereConditions[] = "author LIKE ?";
            $bindings[] = "%{$filters['author']}%";
        }
        
        if (!empty($filters['isbn'])) {
            $whereConditions[] = "isbn = ?";
            $bindings[] = $filters['isbn'];
        }
        
        if (!empty($filters['language'])) {
            $whereConditions[] = "language = ?";
            $bindings[] = $filters['language'];
        }
        
        if (!empty($filters['status'])) {
            $whereConditions[] = "status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['availability'])) {
            if ($filters['availability'] === 'available') {
                $whereConditions[] = "available_copies > 0 AND status = 'active'";
            } elseif ($filters['availability'] === 'unavailable') {
                $whereConditions[] = "(available_copies = 0 OR status != 'active')";
            }
        }
        
        if (!empty($filters['publication_year_from'])) {
            $whereConditions[] = "publication_year >= ?";
            $bindings[] = $filters['publication_year_from'];
        }
        
        if (!empty($filters['publication_year_to'])) {
            $whereConditions[] = "publication_year <= ?";
            $bindings[] = $filters['publication_year_to'];
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM {$instance->table} WHERE {$whereClause}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'title';
        $sortOrder = $filters['sort_order'] ?? 'ASC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['title', 'author', 'isbn', 'category', 'publication_year', 'available_copies', 'created_at'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'title';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'DESC' ? 'DESC' : 'ASC';
        
        // Apply pagination
        $offset = ($page - 1) * $perPage;
        
        // Build final query
        $sql = "SELECT * FROM {$instance->table} WHERE {$whereClause} ORDER BY {$sortBy} {$sortOrder} LIMIT {$perPage} OFFSET {$offset}";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        // Convert to model instances
        $models = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $models[] = $instance->newFromBuilder($data);
        }
        
        return [
            'data' => $models,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => ceil($total / $perPage),
            'from' => $offset + 1,
            'to' => min($offset + $perPage, $total)
        ];
    }

    /**
     * Get books by category
     */
    public static function byCategory(string $category, int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('category', '=', $category)
                    ->where('status', '=', 'active')
                    ->orderBy('title', 'ASC')
                    ->get();
    }

    /**
     * Get available books
     */
    public static function available(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT * FROM {$instance->table} WHERE school_id = ? AND available_copies > 0 AND status = 'active' ORDER BY title ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Get popular books (most issued)
     */
    public static function popular(int $schoolId, int $limit = 10): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT b.*, COUNT(bi.id) as issue_count 
            FROM {$instance->table} b 
            LEFT JOIN book_issues bi ON b.id = bi.book_id 
            WHERE b.school_id = ? AND b.status = 'active'
            GROUP BY b.id 
            ORDER BY issue_count DESC, b.title ASC 
            LIMIT {$limit}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $book = $instance->newFromBuilder($data);
            $book->issue_count = $data['issue_count'];
            $results[] = $book;
        }
        
        return $results;
    }

    /**
     * Get recently added books
     */
    public static function recentlyAdded(int $schoolId, int $limit = 10): array
    {
        return static::forSchool($schoolId)
                    ->where('status', '=', 'active')
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Get overdue books
     */
    public static function overdue(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT b.*, bi.due_date, bi.student_id, s.first_name, s.last_name, s.admission_number
            FROM {$instance->table} b
            INNER JOIN book_issues bi ON b.id = bi.book_id
            INNER JOIN students s ON bi.student_id = s.id
            WHERE b.school_id = ? AND bi.status = 'issued' AND bi.due_date < CURDATE()
            ORDER BY bi.due_date ASC
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $book = $instance->newFromBuilder($data);
            $book->due_date = $data['due_date'];
            $book->student_id = $data['student_id'];
            $book->student_name = $data['first_name'] . ' ' . $data['last_name'];
            $book->admission_number = $data['admission_number'];
            $results[] = $book;
        }
        
        return $results;
    }

    /**
     * Issue book to student
     */
    public function issueToStudent(int $studentId, int $issuedBy, int $days = 14): ?BookIssue
    {
        if (!$this->isAvailable()) {
            return null;
        }
        
        // Create book issue record
        $issue = BookIssue::create([
            'book_id' => $this->id,
            'student_id' => $studentId,
            'issued_by' => $issuedBy,
            'issue_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime("+{$days} days")),
            'condition_on_issue' => $this->condition_status,
            'status' => 'issued',
            'school_id' => $this->school_id
        ]);
        
        // Update available copies
        $this->available_copies--;
        $this->save();
        
        return $issue;
    }

    /**
     * Return book from student
     */
    public function returnFromStudent(int $issueId, int $returnedBy, string $condition = 'good'): bool
    {
        $issue = BookIssue::find($issueId);
        
        if (!$issue || $issue->book_id !== $this->id || $issue->status !== 'issued') {
            return false;
        }
        
        // Calculate fine if overdue
        $fine = 0;
        if (strtotime($issue->due_date) < strtotime(date('Y-m-d'))) {
            $overdueDays = (strtotime(date('Y-m-d')) - strtotime($issue->due_date)) / (60 * 60 * 24);
            $settings = LibrarySetting::forSchool($this->school_id)->first();
            $finePerDay = $settings ? $settings->fine_per_day : 1.00;
            $fine = $overdueDays * $finePerDay;
            
            if ($settings && $fine > $settings->max_fine_amount) {
                $fine = $settings->max_fine_amount;
            }
        }
        
        // Update issue record
        $issue->return_date = date('Y-m-d');
        $issue->returned_by = $returnedBy;
        $issue->condition_on_return = $condition;
        $issue->fine_amount = $fine;
        $issue->status = 'returned';
        $issue->save();
        
        // Update available copies
        $this->available_copies++;
        $this->save();
        
        return true;
    }

    /**
     * Reserve book for student
     */
    public function reserveForStudent(int $studentId, int $days = 3): ?BookReservation
    {
        // Check if student already has active reservation for this book
        $existingReservation = BookReservation::where('book_id', $this->id)
                                            ->where('student_id', $studentId)
                                            ->where('status', 'active')
                                            ->first();
        
        if ($existingReservation) {
            return null;
        }
        
        return BookReservation::create([
            'book_id' => $this->id,
            'student_id' => $studentId,
            'reservation_date' => date('Y-m-d'),
            'expiry_date' => date('Y-m-d', strtotime("+{$days} days")),
            'status' => 'active',
            'school_id' => $this->school_id
        ]);
    }

    /**
     * Get book categories for school
     */
    public static function getCategories(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT DISTINCT category FROM {$instance->table} WHERE school_id = ? ORDER BY category ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $categories = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = $row['category'];
        }
        
        return $categories;
    }

    /**
     * Get book authors for school
     */
    public static function getAuthors(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT DISTINCT author FROM {$instance->table} WHERE school_id = ? ORDER BY author ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $authors = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $authors[] = $row['author'];
        }
        
        return $authors;
    }

    /**
     * Get book languages for school
     */
    public static function getLanguages(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "SELECT DISTINCT language FROM {$instance->table} WHERE school_id = ? ORDER BY language ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $languages = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $languages[] = $row['language'];
        }
        
        return $languages;
    }

    /**
     * Get library statistics
     */
    public static function getStatistics(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        // Total books
        $totalBooks = static::forSchool($schoolId)->count();
        
        // Available books
        $availableBooks = static::forSchool($schoolId)
                               ->where('available_copies', '>', 0)
                               ->where('status', '=', 'active')
                               ->count();
        
        // Issued books
        $issuedBooks = BookIssue::forSchool($schoolId)
                               ->where('status', '=', 'issued')
                               ->count();
        
        // Overdue books
        $overdueBooks = $db->prepare("
            SELECT COUNT(*) as count 
            FROM book_issues 
            WHERE school_id = ? AND status = 'issued' AND due_date < CURDATE()
        ");
        $overdueBooks->execute([$schoolId]);
        $overdueCount = $overdueBooks->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Categories count
        $categoriesCount = count(static::getCategories($schoolId));
        
        return [
            'total_books' => $totalBooks,
            'available_books' => $availableBooks,
            'issued_books' => $issuedBooks,
            'overdue_books' => $overdueCount,
            'categories_count' => $categoriesCount,
            'utilization_rate' => $totalBooks > 0 ? round(($issuedBooks / $totalBooks) * 100, 1) : 0
        ];
    }

    /**
     * Validate book data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'isbn' => 'string|max:20|unique:books,isbn,' . ($this->id ?? 'NULL'),
            'publisher' => 'string|max:255',
            'publication_year' => 'integer|min:1000|max:' . date('Y'),
            'language' => 'string|max:50',
            'pages' => 'integer|min:1',
            'edition' => 'string|max:50',
            'total_copies' => 'required|integer|min:1',
            'available_copies' => 'required|integer|min:0',
            'price' => 'numeric|min:0',
            'purchase_date' => 'date',
            'condition_status' => 'in:excellent,good,fair,poor,damaged',
            'status' => 'in:active,inactive,lost,damaged',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Generate unique book code
     */
    public static function generateBookCode(int $schoolId, string $category): string
    {
        $school = School::find($schoolId);
        $prefix = $school ? strtoupper(substr($school->code, 0, 2)) : 'LB';
        $categoryCode = strtoupper(substr($category, 0, 3));
        
        // Get last book code for this category
        $lastBook = static::forSchool($schoolId)
                         ->where('category', '=', $category)
                         ->orderBy('id', 'DESC')
                         ->first();
        
        $nextNumber = $lastBook ? ($lastBook->id + 1) : 1;
        
        return $prefix . $categoryCode . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Export books data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $books = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($books['data'] as $book) {
            $data[] = [
                'isbn' => $book->isbn,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'publication_year' => $book->publication_year,
                'category' => $book->category,
                'language' => $book->language,
                'pages' => $book->pages,
                'edition' => $book->edition,
                'location' => $book->location,
                'total_copies' => $book->total_copies,
                'available_copies' => $book->available_copies,
                'price' => $book->price,
                'purchase_date' => $book->purchase_date,
                'condition_status' => $book->condition_status,
                'status' => $book->status,
                'created_at' => $book->created_at
            ];
        }
        
        return $data;
    }
}