<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * BookIssue Model
 * Represents book issue and return transactions
 */
class BookIssue extends Model
{
    protected $table = 'book_issues';
    
    protected $fillable = [
        'book_id',
        'student_id',
        'issued_by',
        'issue_date',
        'due_date',
        'return_date',
        'returned_by',
        'fine_amount',
        'fine_paid',
        'condition_on_issue',
        'condition_on_return',
        'notes',
        'status',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get associated book
     */
    public function book(): ?Book
    {
        return Book::find($this->book_id);
    }

    /**
     * Get associated student
     */
    public function student(): ?Student
    {
        return Student::find($this->student_id);
    }

    /**
     * Get user who issued the book
     */
    public function issuedBy(): ?User
    {
        return User::find($this->issued_by);
    }

    /**
     * Get user who returned the book
     */
    public function returnedBy(): ?User
    {
        return $this->returned_by ? User::find($this->returned_by) : null;
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if book is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'issued' && strtotime($this->due_date) < strtotime(date('Y-m-d'));
    }

    /**
     * Get days overdue
     */
    public function getDaysOverdue(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }
        
        return (int) ((strtotime(date('Y-m-d')) - strtotime($this->due_date)) / (60 * 60 * 24));
    }

    /**
     * Calculate fine amount
     */
    public function calculateFine(): float
    {
        if (!$this->isOverdue()) {
            return 0.0;
        }
        
        $daysOverdue = $this->getDaysOverdue();
        $settings = LibrarySetting::forSchool($this->school_id)->first();
        $finePerDay = $settings ? $settings->fine_per_day : 1.00;
        $fine = $daysOverdue * $finePerDay;
        
        if ($settings && $fine > $settings->max_fine_amount) {
            $fine = $settings->max_fine_amount;
        }
        
        return $fine;
    }

    /**
     * Update fine amount
     */
    public function updateFine(): void
    {
        $this->fine_amount = $this->calculateFine();
        $this->save();
    }

    /**
     * Mark fine as paid
     */
    public function markFinePaid(): bool
    {
        $this->fine_paid = true;
        return $this->save();
    }

    /**
     * Get active issues for student
     */
    public static function activeIssuesForStudent(int $studentId, int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('student_id', '=', $studentId)
                    ->where('status', '=', 'issued')
                    ->orderBy('due_date', 'ASC')
                    ->get();
    }

    /**
     * Get overdue issues for school
     */
    public static function overdueIssues(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT bi.*, b.title, b.author, s.first_name, s.last_name, s.admission_number
            FROM {$instance->table} bi
            INNER JOIN books b ON bi.book_id = b.id
            INNER JOIN students s ON bi.student_id = s.id
            WHERE bi.school_id = ? AND bi.status = 'issued' AND bi.due_date < CURDATE()
            ORDER BY bi.due_date ASC
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            $issue->book_title = $data['title'];
            $issue->book_author = $data['author'];
            $issue->student_name = $data['first_name'] . ' ' . $data['last_name'];
            $issue->admission_number = $data['admission_number'];
            $results[] = $issue;
        }
        
        return $results;
    }

    /**
     * Get issues due today
     */
    public static function dueToday(int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('status', '=', 'issued')
                    ->where('due_date', '=', date('Y-m-d'))
                    ->orderBy('student_id', 'ASC')
                    ->get();
    }

    /**
     * Get issues due in next few days
     */
    public static function dueSoon(int $schoolId, int $days = 3): array
    {
        $endDate = date('Y-m-d', strtotime("+{$days} days"));
        
        return static::forSchool($schoolId)
                    ->where('status', '=', 'issued')
                    ->where('due_date', '>', date('Y-m-d'))
                    ->where('due_date', '<=', $endDate)
                    ->orderBy('due_date', 'ASC')
                    ->get();
    }

    /**
     * Get issue history for student
     */
    public static function historyForStudent(int $studentId, int $schoolId, int $limit = 10): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT bi.*, b.title, b.author, b.isbn
            FROM {$instance->table} bi
            INNER JOIN books b ON bi.book_id = b.id
            WHERE bi.student_id = ? AND bi.school_id = ?
            ORDER BY bi.issue_date DESC
            LIMIT {$limit}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$studentId, $schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            $issue->book_title = $data['title'];
            $issue->book_author = $data['author'];
            $issue->book_isbn = $data['isbn'];
            $results[] = $issue;
        }
        
        return $results;
    }

    /**
     * Get issue history for book
     */
    public static function historyForBook(int $bookId, int $schoolId, int $limit = 10): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT bi.*, s.first_name, s.last_name, s.admission_number
            FROM {$instance->table} bi
            INNER JOIN students s ON bi.student_id = s.id
            WHERE bi.book_id = ? AND bi.school_id = ?
            ORDER BY bi.issue_date DESC
            LIMIT {$limit}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$bookId, $schoolId]);
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            $issue->student_name = $data['first_name'] . ' ' . $data['last_name'];
            $issue->admission_number = $data['admission_number'];
            $results[] = $issue;
        }
        
        return $results;
    }

    /**
     * Get issues with pagination and filters
     */
    public static function searchWithPagination(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $instance = new static();
        $db = $instance->db;
        $schoolId = $filters['school_id'] ?? 0;
        
        // Build base query
        $whereConditions = ["bi.school_id = ?"];
        $bindings = [$schoolId];
        
        // Apply search term
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $whereConditions[] = "(b.title LIKE ? OR b.author LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ?)";
            $searchTerm = "%{$term}%";
            $bindings = array_merge($bindings, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Apply other filters
        if (!empty($filters['status'])) {
            $whereConditions[] = "bi.status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['student_id'])) {
            $whereConditions[] = "bi.student_id = ?";
            $bindings[] = $filters['student_id'];
        }
        
        if (!empty($filters['book_id'])) {
            $whereConditions[] = "bi.book_id = ?";
            $bindings[] = $filters['book_id'];
        }
        
        if (!empty($filters['issue_date_from'])) {
            $whereConditions[] = "bi.issue_date >= ?";
            $bindings[] = $filters['issue_date_from'];
        }
        
        if (!empty($filters['issue_date_to'])) {
            $whereConditions[] = "bi.issue_date <= ?";
            $bindings[] = $filters['issue_date_to'];
        }
        
        if (!empty($filters['due_date_from'])) {
            $whereConditions[] = "bi.due_date >= ?";
            $bindings[] = $filters['due_date_from'];
        }
        
        if (!empty($filters['due_date_to'])) {
            $whereConditions[] = "bi.due_date <= ?";
            $bindings[] = $filters['due_date_to'];
        }
        
        if (isset($filters['overdue']) && $filters['overdue']) {
            $whereConditions[] = "bi.status = 'issued' AND bi.due_date < CURDATE()";
        }
        
        if (isset($filters['fine_pending']) && $filters['fine_pending']) {
            $whereConditions[] = "bi.fine_amount > 0 AND bi.fine_paid = FALSE";
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "
            SELECT COUNT(*) as total 
            FROM {$instance->table} bi
            INNER JOIN books b ON bi.book_id = b.id
            INNER JOIN students s ON bi.student_id = s.id
            WHERE {$whereClause}
        ";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'issue_date';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['issue_date', 'due_date', 'return_date', 'fine_amount', 'status'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'issue_date';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
        
        // Apply pagination
        $offset = ($page - 1) * $perPage;
        
        // Build final query
        $sql = "
            SELECT bi.*, b.title, b.author, b.isbn, s.first_name, s.last_name, s.admission_number
            FROM {$instance->table} bi
            INNER JOIN books b ON bi.book_id = b.id
            INNER JOIN students s ON bi.student_id = s.id
            WHERE {$whereClause}
            ORDER BY bi.{$sortBy} {$sortOrder}
            LIMIT {$perPage} OFFSET {$offset}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        // Convert to model instances
        $models = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $issue = $instance->newFromBuilder($data);
            $issue->book_title = $data['title'];
            $issue->book_author = $data['author'];
            $issue->book_isbn = $data['isbn'];
            $issue->student_name = $data['first_name'] . ' ' . $data['last_name'];
            $issue->admission_number = $data['admission_number'];
            $models[] = $issue;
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
     * Get issue statistics
     */
    public static function getStatistics(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        // Total issues
        $totalIssues = static::forSchool($schoolId)->count();
        
        // Active issues
        $activeIssues = static::forSchool($schoolId)->where('status', '=', 'issued')->count();
        
        // Overdue issues
        $overdueStmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM {$instance->table} 
            WHERE school_id = ? AND status = 'issued' AND due_date < CURDATE()
        ");
        $overdueStmt->execute([$schoolId]);
        $overdueIssues = $overdueStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total fines
        $fineStmt = $db->prepare("
            SELECT SUM(fine_amount) as total_fines, SUM(CASE WHEN fine_paid = TRUE THEN fine_amount ELSE 0 END) as paid_fines
            FROM {$instance->table} 
            WHERE school_id = ? AND fine_amount > 0
        ");
        $fineStmt->execute([$schoolId]);
        $fineData = $fineStmt->fetch(PDO::FETCH_ASSOC);
        
        $totalFines = (float) ($fineData['total_fines'] ?? 0);
        $paidFines = (float) ($fineData['paid_fines'] ?? 0);
        $pendingFines = $totalFines - $paidFines;
        
        // Issues this month
        $thisMonthStmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM {$instance->table} 
            WHERE school_id = ? AND issue_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        ");
        $thisMonthStmt->execute([$schoolId]);
        $thisMonthIssues = $thisMonthStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return [
            'total_issues' => $totalIssues,
            'active_issues' => $activeIssues,
            'overdue_issues' => $overdueIssues,
            'total_fines' => $totalFines,
            'paid_fines' => $paidFines,
            'pending_fines' => $pendingFines,
            'this_month_issues' => $thisMonthIssues,
            'return_rate' => $totalIssues > 0 ? round((($totalIssues - $activeIssues) / $totalIssues) * 100, 1) : 0
        ];
    }

    /**
     * Send overdue reminders
     */
    public static function sendOverdueReminders(int $schoolId): array
    {
        $overdueIssues = static::overdueIssues($schoolId);
        $reminders = [];
        
        foreach ($overdueIssues as $issue) {
            // Here you would integrate with notification service
            // For now, just collect the data
            $reminders[] = [
                'student_id' => $issue->student_id,
                'student_name' => $issue->student_name,
                'book_title' => $issue->book_title,
                'due_date' => $issue->due_date,
                'days_overdue' => $issue->getDaysOverdue(),
                'fine_amount' => $issue->calculateFine()
            ];
        }
        
        return $reminders;
    }

    /**
     * Validate issue data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'book_id' => 'required|integer|exists:books,id',
            'student_id' => 'required|integer|exists:students,id',
            'issued_by' => 'required|integer|exists:users,id',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after:issue_date',
            'return_date' => 'date|after_or_equal:issue_date',
            'returned_by' => 'integer|exists:users,id',
            'fine_amount' => 'numeric|min:0',
            'fine_paid' => 'boolean',
            'condition_on_issue' => 'in:excellent,good,fair,poor',
            'condition_on_return' => 'in:excellent,good,fair,poor,damaged,lost',
            'status' => 'in:issued,returned,overdue,lost,damaged',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Export issues data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $issues = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($issues['data'] as $issue) {
            $data[] = [
                'book_title' => $issue->book_title,
                'book_author' => $issue->book_author,
                'book_isbn' => $issue->book_isbn,
                'student_name' => $issue->student_name,
                'admission_number' => $issue->admission_number,
                'issue_date' => $issue->issue_date,
                'due_date' => $issue->due_date,
                'return_date' => $issue->return_date,
                'fine_amount' => $issue->fine_amount,
                'fine_paid' => $issue->fine_paid ? 'Yes' : 'No',
                'condition_on_issue' => $issue->condition_on_issue,
                'condition_on_return' => $issue->condition_on_return,
                'status' => $issue->status,
                'notes' => $issue->notes,
                'created_at' => $issue->created_at
            ];
        }
        
        return $data;
    }
}