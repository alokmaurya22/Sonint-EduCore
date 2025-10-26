<?php

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * BookReservation Model
 * Represents book reservations by students
 */
class BookReservation extends Model
{
    protected $table = 'book_reservations';
    
    protected $fillable = [
        'book_id',
        'student_id',
        'reservation_date',
        'expiry_date',
        'status',
        'priority',
        'notes',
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
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if reservation is expired
     */
    public function isExpired(): bool
    {
        return strtotime($this->expiry_date) < strtotime(date('Y-m-d'));
    }

    /**
     * Check if reservation is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active' && !$this->isExpired();
    }

    /**
     * Fulfill reservation (convert to issue)
     */
    public function fulfill(int $issuedBy, int $days = 14): ?BookIssue
    {
        if (!$this->isActive()) {
            return null;
        }
        
        $book = $this->book();
        if (!$book || !$book->isAvailable()) {
            return null;
        }
        
        // Issue book to student
        $issue = $book->issueToStudent($this->student_id, $issuedBy, $days);
        
        if ($issue) {
            // Mark reservation as fulfilled
            $this->status = 'fulfilled';
            $this->save();
        }
        
        return $issue;
    }

    /**
     * Cancel reservation
     */
    public function cancel(): bool
    {
        $this->status = 'cancelled';
        return $this->save();
    }

    /**
     * Expire reservation
     */
    public function expire(): bool
    {
        $this->status = 'expired';
        return $this->save();
    }

    /**
     * Get active reservations for student
     */
    public static function activeReservationsForStudent(int $studentId, int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('student_id', '=', $studentId)
                    ->where('status', '=', 'active')
                    ->where('expiry_date', '>=', date('Y-m-d'))
                    ->orderBy('reservation_date', 'ASC')
                    ->get();
    }

    /**
     * Get active reservations for book
     */
    public static function activeReservationsForBook(int $bookId, int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('book_id', '=', $bookId)
                    ->where('status', '=', 'active')
                    ->where('expiry_date', '>=', date('Y-m-d'))
                    ->orderBy('priority', 'ASC')
                    ->orderBy('reservation_date', 'ASC')
                    ->get();
    }

    /**
     * Get expired reservations
     */
    public static function expiredReservations(int $schoolId): array
    {
        return static::forSchool($schoolId)
                    ->where('status', '=', 'active')
                    ->where('expiry_date', '<', date('Y-m-d'))
                    ->orderBy('expiry_date', 'ASC')
                    ->get();
    }

    /**
     * Get reservations expiring soon
     */
    public static function expiringSoon(int $schoolId, int $days = 1): array
    {
        $endDate = date('Y-m-d', strtotime("+{$days} days"));
        
        return static::forSchool($schoolId)
                    ->where('status', '=', 'active')
                    ->where('expiry_date', '>', date('Y-m-d'))
                    ->where('expiry_date', '<=', $endDate)
                    ->orderBy('expiry_date', 'ASC')
                    ->get();
    }

    /**
     * Get reservations with pagination and filters
     */
    public static function searchWithPagination(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $instance = new static();
        $db = $instance->db;
        $schoolId = $filters['school_id'] ?? 0;
        
        // Build base query
        $whereConditions = ["br.school_id = ?"];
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
            $whereConditions[] = "br.status = ?";
            $bindings[] = $filters['status'];
        }
        
        if (!empty($filters['student_id'])) {
            $whereConditions[] = "br.student_id = ?";
            $bindings[] = $filters['student_id'];
        }
        
        if (!empty($filters['book_id'])) {
            $whereConditions[] = "br.book_id = ?";
            $bindings[] = $filters['book_id'];
        }
        
        if (!empty($filters['reservation_date_from'])) {
            $whereConditions[] = "br.reservation_date >= ?";
            $bindings[] = $filters['reservation_date_from'];
        }
        
        if (!empty($filters['reservation_date_to'])) {
            $whereConditions[] = "br.reservation_date <= ?";
            $bindings[] = $filters['reservation_date_to'];
        }
        
        if (isset($filters['expired']) && $filters['expired']) {
            $whereConditions[] = "br.status = 'active' AND br.expiry_date < CURDATE()";
        }
        
        if (isset($filters['expiring_soon']) && $filters['expiring_soon']) {
            $days = $filters['expiring_days'] ?? 3;
            $endDate = date('Y-m-d', strtotime("+{$days} days"));
            $whereConditions[] = "br.status = 'active' AND br.expiry_date > CURDATE() AND br.expiry_date <= '{$endDate}'";
        }
        
        $whereClause = implode(' AND ', $whereConditions);
        
        // Get total count
        $countSql = "
            SELECT COUNT(*) as total 
            FROM {$instance->table} br
            INNER JOIN books b ON br.book_id = b.id
            INNER JOIN students s ON br.student_id = s.id
            WHERE {$whereClause}
        ";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'reservation_date';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['reservation_date', 'expiry_date', 'priority', 'status'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'reservation_date';
        }
        
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';
        
        // Apply pagination
        $offset = ($page - 1) * $perPage;
        
        // Build final query
        $sql = "
            SELECT br.*, b.title, b.author, b.isbn, s.first_name, s.last_name, s.admission_number
            FROM {$instance->table} br
            INNER JOIN books b ON br.book_id = b.id
            INNER JOIN students s ON br.student_id = s.id
            WHERE {$whereClause}
            ORDER BY br.{$sortBy} {$sortOrder}
            LIMIT {$perPage} OFFSET {$offset}
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        
        // Convert to model instances
        $models = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $reservation = $instance->newFromBuilder($data);
            $reservation->book_title = $data['title'];
            $reservation->book_author = $data['author'];
            $reservation->book_isbn = $data['isbn'];
            $reservation->student_name = $data['first_name'] . ' ' . $data['last_name'];
            $reservation->admission_number = $data['admission_number'];
            $models[] = $reservation;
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
     * Get reservation statistics
     */
    public static function getStatistics(int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        // Total reservations
        $totalReservations = static::forSchool($schoolId)->count();
        
        // Active reservations
        $activeReservations = static::forSchool($schoolId)
                                   ->where('status', '=', 'active')
                                   ->where('expiry_date', '>=', date('Y-m-d'))
                                   ->count();
        
        // Expired reservations
        $expiredReservations = static::forSchool($schoolId)
                                    ->where('status', '=', 'active')
                                    ->where('expiry_date', '<', date('Y-m-d'))
                                    ->count();
        
        // Fulfilled reservations
        $fulfilledReservations = static::forSchool($schoolId)
                                      ->where('status', '=', 'fulfilled')
                                      ->count();
        
        // Cancelled reservations
        $cancelledReservations = static::forSchool($schoolId)
                                      ->where('status', '=', 'cancelled')
                                      ->count();
        
        // Reservations this month
        $thisMonthStmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM {$instance->table} 
            WHERE school_id = ? AND reservation_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        ");
        $thisMonthStmt->execute([$schoolId]);
        $thisMonthReservations = $thisMonthStmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return [
            'total_reservations' => $totalReservations,
            'active_reservations' => $activeReservations,
            'expired_reservations' => $expiredReservations,
            'fulfilled_reservations' => $fulfilledReservations,
            'cancelled_reservations' => $cancelledReservations,
            'this_month_reservations' => $thisMonthReservations,
            'fulfillment_rate' => $totalReservations > 0 ? round(($fulfilledReservations / $totalReservations) * 100, 1) : 0
        ];
    }

    /**
     * Process expired reservations
     */
    public static function processExpiredReservations(int $schoolId): int
    {
        $expiredReservations = static::expiredReservations($schoolId);
        $count = 0;
        
        foreach ($expiredReservations as $reservation) {
            $reservation->expire();
            $count++;
        }
        
        return $count;
    }

    /**
     * Get next in queue for book
     */
    public static function getNextInQueue(int $bookId, int $schoolId): ?self
    {
        $reservations = static::activeReservationsForBook($bookId, $schoolId);
        return !empty($reservations) ? $reservations[0] : null;
    }

    /**
     * Check if student can reserve book
     */
    public static function canStudentReserve(int $studentId, int $bookId, int $schoolId): bool
    {
        // Check if student already has active reservation for this book
        $existingReservation = static::forSchool($schoolId)
                                    ->where('student_id', '=', $studentId)
                                    ->where('book_id', '=', $bookId)
                                    ->where('status', '=', 'active')
                                    ->where('expiry_date', '>=', date('Y-m-d'))
                                    ->first();
        
        if ($existingReservation) {
            return false;
        }
        
        // Check if student already has the book issued
        $activeIssue = BookIssue::forSchool($schoolId)
                               ->where('student_id', '=', $studentId)
                               ->where('book_id', '=', $bookId)
                               ->where('status', '=', 'issued')
                               ->first();
        
        return !$activeIssue;
    }

    /**
     * Get reservation queue for book
     */
    public static function getQueueForBook(int $bookId, int $schoolId): array
    {
        $instance = new static();
        $db = $instance->db;
        
        $sql = "
            SELECT br.*, s.first_name, s.last_name, s.admission_number
            FROM {$instance->table} br
            INNER JOIN students s ON br.student_id = s.id
            WHERE br.book_id = ? AND br.school_id = ? AND br.status = 'active' AND br.expiry_date >= CURDATE()
            ORDER BY br.priority ASC, br.reservation_date ASC
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$bookId, $schoolId]);
        
        $results = [];
        $position = 1;
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $reservation = $instance->newFromBuilder($data);
            $reservation->student_name = $data['first_name'] . ' ' . $data['last_name'];
            $reservation->admission_number = $data['admission_number'];
            $reservation->queue_position = $position++;
            $results[] = $reservation;
        }
        
        return $results;
    }

    /**
     * Validate reservation data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'book_id' => 'required|integer|exists:books,id',
            'student_id' => 'required|integer|exists:students,id',
            'reservation_date' => 'required|date',
            'expiry_date' => 'required|date|after:reservation_date',
            'status' => 'in:active,fulfilled,expired,cancelled',
            'priority' => 'integer|min:1|max:10',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }

    /**
     * Export reservations data
     */
    public static function exportData(array $filters = [], string $format = 'csv'): array
    {
        $reservations = static::searchWithPagination($filters, 1000, 1); // Get up to 1000 records
        
        $data = [];
        foreach ($reservations['data'] as $reservation) {
            $data[] = [
                'book_title' => $reservation->book_title,
                'book_author' => $reservation->book_author,
                'book_isbn' => $reservation->book_isbn,
                'student_name' => $reservation->student_name,
                'admission_number' => $reservation->admission_number,
                'reservation_date' => $reservation->reservation_date,
                'expiry_date' => $reservation->expiry_date,
                'status' => $reservation->status,
                'priority' => $reservation->priority,
                'notes' => $reservation->notes,
                'created_at' => $reservation->created_at
            ];
        }
        
        return $data;
    }
}