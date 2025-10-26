<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookIssue;
use App\Models\BookReservation;
use App\Models\Student;
use App\Models\LibrarySetting;
use Exception;

/**
 * Library Service
 * Handles library business logic and operations
 */
class LibraryService
{
    /**
     * Issue a book to a student
     */
    public function issueBook(int $bookId, int $studentId, int $issuedBy, int $days, string $notes, int $schoolId): array
    {
        try {
            // Validate book
            $book = Book::find($bookId);
            if (!$book || $book->school_id !== $schoolId) {
                return ['success' => false, 'message' => 'Book not found'];
            }
            
            if (!$book->isAvailable()) {
                return ['success' => false, 'message' => 'Book is not available for issue'];
            }
            
            // Validate student
            $student = Student::find($studentId);
            if (!$student || $student->school_id !== $schoolId || !$student->isActive()) {
                return ['success' => false, 'message' => 'Student not found or inactive'];
            }
            
            // Check library settings and student quota
            $librarySettings = LibrarySetting::getForSchool($schoolId);
            if (!$librarySettings->canStudentBorrowMore($studentId)) {
                return ['success' => false, 'message' => 'Student has reached maximum book borrowing limit'];
            }
            
            // Check if student has any overdue books
            $overdueIssues = BookIssue::forSchool($schoolId)
                                    ->where('student_id', '=', $studentId)
                                    ->where('status', '=', 'issued')
                                    ->get();
            
            foreach ($overdueIssues as $issue) {
                if ($issue->isOverdue()) {
                    return ['success' => false, 'message' => 'Student has overdue books. Please return them first.'];
                }
            }
            
            // Check if student has unpaid fines
            $unpaidFines = BookIssue::forSchool($schoolId)
                                  ->where('student_id', '=', $studentId)
                                  ->where('fine_amount', '>', 0)
                                  ->where('fine_paid', '=', false)
                                  ->get();
            
            if (!empty($unpaidFines)) {
                return ['success' => false, 'message' => 'Student has unpaid fines. Please clear them first.'];
            }
            
            // Issue the book
            $issue = $book->issueToStudent($studentId, $issuedBy, $days);
            if (!$issue) {
                return ['success' => false, 'message' => 'Failed to issue book'];
            }
            
            // Add notes if provided
            if (!empty($notes)) {
                $issue->notes = $notes;
                $issue->save();
            }
            
            // Check if there's a reservation for this book by this student
            $reservation = BookReservation::forSchool($schoolId)
                                        ->where('book_id', '=', $bookId)
                                        ->where('student_id', '=', $studentId)
                                        ->where('status', '=', 'active')
                                        ->first();
            
            if ($reservation) {
                $reservation->status = 'fulfilled';
                $reservation->save();
            }
            
            return [
                'success' => true, 
                'message' => 'Book issued successfully',
                'issue' => $issue
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error issuing book: ' . $e->getMessage()];
        }
    }

    /**
     * Return a book from a student
     */
    public function returnBook(int $issueId, int $returnedBy, string $condition, string $notes, bool $fineWaived, int $schoolId): array
    {
        try {
            // Validate issue
            $issue = BookIssue::find($issueId);
            if (!$issue || $issue->school_id !== $schoolId || $issue->status !== 'issued') {
                return ['success' => false, 'message' => 'Issue not found or already returned'];
            }
            
            $book = $issue->book();
            if (!$book) {
                return ['success' => false, 'message' => 'Associated book not found'];
            }
            
            // Calculate fine
            $fine = $issue->calculateFine();
            if ($fineWaived) {
                $fine = 0;
            }
            
            // Update issue record
            $issue->return_date = date('Y-m-d');
            $issue->returned_by = $returnedBy;
            $issue->condition_on_return = $condition;
            $issue->fine_amount = $fine;
            $issue->status = 'returned';
            
            if (!empty($notes)) {
                $issue->notes = ($issue->notes ? $issue->notes . "\n" : '') . "Return notes: " . $notes;
            }
            
            $issue->save();
            
            // Update book availability
            $book->available_copies++;
            $book->save();
            
            // Check if book condition affects book status
            if (in_array($condition, ['damaged', 'lost'])) {
                $book->total_copies--;
                $book->available_copies--;
                $book->save();
                
                // Update issue status
                $issue->status = $condition;
                $issue->save();
            }
            
            // Check if there are any reservations for this book
            $nextReservation = BookReservation::getNextInQueue($book->id, $schoolId);
            if ($nextReservation && $book->isAvailable()) {
                // Notify student about book availability
                // This would integrate with notification service
            }
            
            return [
                'success' => true, 
                'message' => 'Book returned successfully',
                'fine' => $fine,
                'issue' => $issue
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error returning book: ' . $e->getMessage()];
        }
    }

    /**
     * Create a book reservation
     */
    public function createReservation(int $bookId, int $studentId, int $schoolId): array
    {
        try {
            // Validate book
            $book = Book::find($bookId);
            if (!$book || $book->school_id !== $schoolId) {
                return ['success' => false, 'message' => 'Book not found'];
            }
            
            // Validate student
            $student = Student::find($studentId);
            if (!$student || $student->school_id !== $schoolId || !$student->isActive()) {
                return ['success' => false, 'message' => 'Student not found or inactive'];
            }
            
            // Check if book is available (no need to reserve if available)
            if ($book->isAvailable()) {
                return ['success' => false, 'message' => 'Book is currently available. Please issue directly.'];
            }
            
            // Check if student can reserve this book
            if (!BookReservation::canStudentReserve($studentId, $bookId, $schoolId)) {
                return ['success' => false, 'message' => 'Student already has a reservation for this book or has it issued'];
            }
            
            // Create reservation
            $librarySettings = LibrarySetting::getForSchool($schoolId);
            $reservation = $book->reserveForStudent($studentId, $librarySettings->reservation_expiry_days);
            
            if (!$reservation) {
                return ['success' => false, 'message' => 'Failed to create reservation'];
            }
            
            return [
                'success' => true, 
                'message' => 'Reservation created successfully',
                'reservation' => $reservation
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error creating reservation: ' . $e->getMessage()];
        }
    }

    /**
     * Fulfill a reservation (convert to issue)
     */
    public function fulfillReservation(int $reservationId, int $issuedBy, int $schoolId): array
    {
        try {
            // Validate reservation
            $reservation = BookReservation::find($reservationId);
            if (!$reservation || $reservation->school_id !== $schoolId || !$reservation->isActive()) {
                return ['success' => false, 'message' => 'Reservation not found or expired'];
            }
            
            $librarySettings = LibrarySetting::getForSchool($schoolId);
            $issue = $reservation->fulfill($issuedBy, $librarySettings->default_issue_days);
            
            if (!$issue) {
                return ['success' => false, 'message' => 'Failed to fulfill reservation. Book may not be available.'];
            }
            
            return [
                'success' => true, 
                'message' => 'Reservation fulfilled successfully',
                'issue' => $issue
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error fulfilling reservation: ' . $e->getMessage()];
        }
    }

    /**
     * Renew a book issue
     */
    public function renewBook(int $issueId, int $renewedBy, int $schoolId): array
    {
        try {
            // Validate issue
            $issue = BookIssue::find($issueId);
            if (!$issue || $issue->school_id !== $schoolId || $issue->status !== 'issued') {
                return ['success' => false, 'message' => 'Issue not found or already returned'];
            }
            
            $librarySettings = LibrarySetting::getForSchool($schoolId);
            
            // Check if renewals are allowed
            if (!$librarySettings->canRenewIssue($issue)) {
                return ['success' => false, 'message' => 'Book cannot be renewed. It may be overdue or renewal limit reached.'];
            }
            
            // Check if there are reservations for this book
            $book = $issue->book();
            $reservations = BookReservation::activeReservationsForBook($book->id, $schoolId);
            if (!empty($reservations)) {
                return ['success' => false, 'message' => 'Book cannot be renewed as there are pending reservations'];
            }
            
            // Renew the book
            $newDueDate = $librarySettings->getRenewalDueDate($issue->due_date);
            $issue->due_date = $newDueDate;
            $issue->notes = ($issue->notes ? $issue->notes . "\n" : '') . "Renewed on " . date('Y-m-d') . " by user ID: " . $renewedBy;
            $issue->save();
            
            return [
                'success' => true, 
                'message' => 'Book renewed successfully',
                'new_due_date' => $newDueDate,
                'issue' => $issue
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error renewing book: ' . $e->getMessage()];
        }
    }

    /**
     * Process expired reservations
     */
    public function processExpiredReservations(int $schoolId): array
    {
        try {
            $count = BookReservation::processExpiredReservations($schoolId);
            
            return [
                'success' => true,
                'message' => "Processed {$count} expired reservations",
                'count' => $count
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error processing expired reservations: ' . $e->getMessage()];
        }
    }

    /**
     * Update overdue book statuses
     */
    public function updateOverdueStatuses(int $schoolId): array
    {
        try {
            $overdueIssues = BookIssue::forSchool($schoolId)
                                    ->where('status', '=', 'issued')
                                    ->get();
            
            $count = 0;
            foreach ($overdueIssues as $issue) {
                if ($issue->isOverdue()) {
                    $issue->status = 'overdue';
                    $issue->updateFine();
                    $issue->save();
                    $count++;
                }
            }
            
            return [
                'success' => true,
                'message' => "Updated {$count} overdue book statuses",
                'count' => $count
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error updating overdue statuses: ' . $e->getMessage()];
        }
    }

    /**
     * Get library dashboard data
     */
    public function getDashboardData(int $schoolId): array
    {
        try {
            $bookStats = Book::getStatistics($schoolId);
            $issueStats = BookIssue::getStatistics($schoolId);
            $reservationStats = BookReservation::getStatistics($schoolId);
            
            // Get recent activities
            $recentIssues = BookIssue::forSchool($schoolId)
                                   ->orderBy('created_at', 'DESC')
                                   ->limit(5)
                                   ->get();
            
            $recentReturns = BookIssue::forSchool($schoolId)
                                    ->where('status', '=', 'returned')
                                    ->orderBy('return_date', 'DESC')
                                    ->limit(5)
                                    ->get();
            
            // Get alerts
            $overdueBooks = BookIssue::overdueIssues($schoolId);
            $expiredReservations = BookReservation::expiredReservations($schoolId);
            $dueSoonBooks = BookIssue::dueSoon($schoolId, 3);
            
            return [
                'success' => true,
                'data' => [
                    'book_stats' => $bookStats,
                    'issue_stats' => $issueStats,
                    'reservation_stats' => $reservationStats,
                    'recent_issues' => $recentIssues,
                    'recent_returns' => $recentReturns,
                    'alerts' => [
                        'overdue_books' => count($overdueBooks),
                        'expired_reservations' => count($expiredReservations),
                        'due_soon_books' => count($dueSoonBooks)
                    ]
                ]
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error getting dashboard data: ' . $e->getMessage()];
        }
    }

    /**
     * Search books with advanced filters
     */
    public function searchBooks(array $filters, int $page = 1, int $perPage = 20): array
    {
        try {
            $books = Book::searchWithPagination($filters, $perPage, $page);
            
            return [
                'success' => true,
                'data' => $books
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error searching books: ' . $e->getMessage()];
        }
    }

    /**
     * Get student library profile
     */
    public function getStudentProfile(int $studentId, int $schoolId): array
    {
        try {
            $student = Student::find($studentId);
            if (!$student || $student->school_id !== $schoolId) {
                return ['success' => false, 'message' => 'Student not found'];
            }
            
            $activeIssues = BookIssue::activeIssuesForStudent($studentId, $schoolId);
            $issueHistory = BookIssue::historyForStudent($studentId, $schoolId, 20);
            $activeReservations = BookReservation::activeReservationsForStudent($studentId, $schoolId);
            
            $librarySettings = LibrarySetting::getForSchool($schoolId);
            $remainingQuota = $librarySettings->getRemainingQuota($studentId);
            
            // Calculate total fines
            $totalFines = 0;
            $unpaidFines = 0;
            foreach ($activeIssues as $issue) {
                $fine = $issue->calculateFine();
                $totalFines += $fine;
                if (!$issue->fine_paid) {
                    $unpaidFines += $fine;
                }
            }
            
            return [
                'success' => true,
                'data' => [
                    'student' => $student,
                    'active_issues' => $activeIssues,
                    'issue_history' => $issueHistory,
                    'active_reservations' => $activeReservations,
                    'remaining_quota' => $remainingQuota,
                    'total_fines' => $totalFines,
                    'unpaid_fines' => $unpaidFines,
                    'library_settings' => $librarySettings
                ]
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error getting student profile: ' . $e->getMessage()];
        }
    }
}