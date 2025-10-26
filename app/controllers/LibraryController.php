<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\BookReservation;
use App\Models\Student;
use App\Models\LibrarySetting;
use App\Services\LibraryService;

/**
 * Library Controller
 * Handles library management operations
 */
class LibraryController extends Controller
{
    private $libraryService;

    public function __construct()
    {
        parent::__construct();
        $this->libraryService = new LibraryService();
    }

    /**
     * Display library dashboard
     */
    public function index()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        // Get library statistics
        $bookStats = Book::getStatistics($schoolId);
        $issueStats = BookIssue::getStatistics($schoolId);
        $reservationStats = BookReservation::getStatistics($schoolId);
        
        // Get recent activities
        $recentIssues = BookIssue::forSchool($schoolId)
                                ->orderBy('created_at', 'DESC')
                                ->limit(5)
                                ->get();
        
        $overdueBooks = Book::overdue($schoolId);
        $lowStockBooks = []; // Will be implemented in inventory section
        
        $data = [
            'book_stats' => $bookStats,
            'issue_stats' => $issueStats,
            'reservation_stats' => $reservationStats,
            'recent_issues' => $recentIssues,
            'overdue_books' => $overdueBooks,
            'low_stock_books' => $lowStockBooks
        ];
        
        $this->view('library/dashboard', $data);
    }

    /**
     * Display book catalog
     */
    public function books()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $filters = [
            'school_id' => $schoolId,
            'search' => $_GET['search'] ?? '',
            'category' => $_GET['category'] ?? '',
            'author' => $_GET['author'] ?? '',
            'availability' => $_GET['availability'] ?? '',
            'sort_by' => $_GET['sort_by'] ?? 'title',
            'sort_order' => $_GET['sort_order'] ?? 'ASC'
        ];
        
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        
        $books = Book::searchWithPagination($filters, $perPage, $page);
        $categories = Book::getCategories($schoolId);
        $authors = Book::getAuthors($schoolId);
        
        $data = [
            'books' => $books,
            'categories' => $categories,
            'authors' => $authors,
            'filters' => $filters,
            'current_page' => $page
        ];
        
        $this->view('library/books/index', $data);
    }

    /**
     * Show book details
     */
    public function showBook($id)
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $book = Book::find($id);
        if (!$book || $book->school_id !== $schoolId) {
            $this->redirect('/library/books', 'Book not found');
            return;
        }
        
        $issueHistory = BookIssue::historyForBook($id, $schoolId, 10);
        $reservationQueue = BookReservation::getQueueForBook($id, $schoolId);
        $activeIssues = $book->activeIssues()->get();
        
        $data = [
            'book' => $book,
            'issue_history' => $issueHistory,
            'reservation_queue' => $reservationQueue,
            'active_issues' => $activeIssues
        ];
        
        $this->view('library/books/show', $data);
    }

    /**
     * Show book issue form
     */
    public function issueForm($bookId = null)
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $book = null;
        if ($bookId) {
            $book = Book::find($bookId);
            if (!$book || $book->school_id !== $schoolId) {
                $this->redirect('/library/books', 'Book not found');
                return;
            }
        }
        
        // Get available books if no specific book selected
        $availableBooks = $book ? [$book] : Book::available($schoolId);
        
        // Get active students
        $students = Student::forSchool($schoolId)
                          ->where('status', '=', 'active')
                          ->orderBy('first_name', 'ASC')
                          ->get();
        
        $librarySettings = LibrarySetting::getForSchool($schoolId);
        
        $data = [
            'book' => $book,
            'available_books' => $availableBooks,
            'students' => $students,
            'library_settings' => $librarySettings
        ];
        
        $this->view('library/issue/form', $data);
    }

    /**
     * Process book issue
     */
    public function issueBook()
    {
        $this->requireAuth(['admin', 'teacher']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        $userId = $this->getCurrentUserId();
        
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $issueDays = (int) ($_POST['issue_days'] ?? 14);
        $notes = trim($_POST['notes'] ?? '');
        
        try {
            $result = $this->libraryService->issueBook($bookId, $studentId, $userId, $issueDays, $notes, $schoolId);
            
            if ($result['success']) {
                $this->redirect('/library/issues', 'Book issued successfully');
            } else {
                $this->redirect('/library/issue', $result['message']);
            }
        } catch (Exception $e) {
            $this->redirect('/library/issue', 'Error issuing book: ' . $e->getMessage());
        }
    }

    /**
     * Display book issues
     */
    public function issues()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $filters = [
            'school_id' => $schoolId,
            'search' => $_GET['search'] ?? '',
            'status' => $_GET['status'] ?? '',
            'student_id' => $_GET['student_id'] ?? '',
            'overdue' => isset($_GET['overdue']) ? (bool) $_GET['overdue'] : false,
            'sort_by' => $_GET['sort_by'] ?? 'issue_date',
            'sort_order' => $_GET['sort_order'] ?? 'DESC'
        ];
        
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        
        $issues = BookIssue::searchWithPagination($filters, $perPage, $page);
        
        $data = [
            'issues' => $issues,
            'filters' => $filters,
            'current_page' => $page
        ];
        
        $this->view('library/issues/index', $data);
    }

    /**
     * Show book return form
     */
    public function returnForm($issueId)
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $issue = BookIssue::find($issueId);
        if (!$issue || $issue->school_id !== $schoolId || $issue->status !== 'issued') {
            $this->redirect('/library/issues', 'Issue not found or already returned');
            return;
        }
        
        $book = $issue->book();
        $student = $issue->student();
        
        // Calculate fine if overdue
        $fine = $issue->calculateFine();
        
        $data = [
            'issue' => $issue,
            'book' => $book,
            'student' => $student,
            'fine' => $fine
        ];
        
        $this->view('library/return/form', $data);
    }

    /**
     * Process book return
     */
    public function returnBook()
    {
        $this->requireAuth(['admin', 'teacher']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        $userId = $this->getCurrentUserId();
        
        $issueId = (int) ($_POST['issue_id'] ?? 0);
        $condition = $_POST['condition'] ?? 'good';
        $notes = trim($_POST['notes'] ?? '');
        $fineWaived = isset($_POST['waive_fine']) ? (bool) $_POST['waive_fine'] : false;
        
        try {
            $result = $this->libraryService->returnBook($issueId, $userId, $condition, $notes, $fineWaived, $schoolId);
            
            if ($result['success']) {
                $this->redirect('/library/issues', 'Book returned successfully');
            } else {
                $this->redirect('/library/return/' . $issueId, $result['message']);
            }
        } catch (Exception $e) {
            $this->redirect('/library/return/' . $issueId, 'Error returning book: ' . $e->getMessage());
        }
    }

    /**
     * Display book reservations
     */
    public function reservations()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $filters = [
            'school_id' => $schoolId,
            'search' => $_GET['search'] ?? '',
            'status' => $_GET['status'] ?? 'active',
            'student_id' => $_GET['student_id'] ?? '',
            'sort_by' => $_GET['sort_by'] ?? 'reservation_date',
            'sort_order' => $_GET['sort_order'] ?? 'DESC'
        ];
        
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        
        $reservations = BookReservation::searchWithPagination($filters, $perPage, $page);
        
        $data = [
            'reservations' => $reservations,
            'filters' => $filters,
            'current_page' => $page
        ];
        
        $this->view('library/reservations/index', $data);
    }

    /**
     * Create book reservation
     */
    public function createReservation()
    {
        $this->requireAuth();
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        
        try {
            $result = $this->libraryService->createReservation($bookId, $studentId, $schoolId);
            
            if ($result['success']) {
                $this->jsonResponse(['success' => true, 'message' => 'Reservation created successfully']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => $result['message']]);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error creating reservation: ' . $e->getMessage()]);
        }
    }

    /**
     * Fulfill reservation (convert to issue)
     */
    public function fulfillReservation($reservationId)
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        $userId = $this->getCurrentUserId();
        
        try {
            $result = $this->libraryService->fulfillReservation($reservationId, $userId, $schoolId);
            
            if ($result['success']) {
                $this->redirect('/library/reservations', 'Reservation fulfilled successfully');
            } else {
                $this->redirect('/library/reservations', $result['message']);
            }
        } catch (Exception $e) {
            $this->redirect('/library/reservations', 'Error fulfilling reservation: ' . $e->getMessage());
        }
    }

    /**
     * Cancel reservation
     */
    public function cancelReservation($reservationId)
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $reservation = BookReservation::find($reservationId);
        if (!$reservation || $reservation->school_id !== $schoolId) {
            $this->jsonResponse(['success' => false, 'message' => 'Reservation not found']);
            return;
        }
        
        // Check if user can cancel (admin/teacher or the student who made the reservation)
        $currentUser = $this->getCurrentUser();
        if (!in_array($currentUser->role, ['admin', 'teacher']) && $reservation->student_id !== $currentUser->id) {
            $this->jsonResponse(['success' => false, 'message' => 'Not authorized to cancel this reservation']);
            return;
        }
        
        try {
            $reservation->cancel();
            $this->jsonResponse(['success' => true, 'message' => 'Reservation cancelled successfully']);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Error cancelling reservation: ' . $e->getMessage()]);
        }
    }

    /**
     * Display overdue books
     */
    public function overdue()
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $overdueIssues = BookIssue::overdueIssues($schoolId);
        
        $data = [
            'overdue_issues' => $overdueIssues
        ];
        
        $this->view('library/overdue/index', $data);
    }

    /**
     * Send overdue reminders
     */
    public function sendReminders()
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        try {
            $reminders = BookIssue::sendOverdueReminders($schoolId);
            $count = count($reminders);
            
            $this->redirect('/library/overdue', "Sent {$count} overdue reminders successfully");
        } catch (Exception $e) {
            $this->redirect('/library/overdue', 'Error sending reminders: ' . $e->getMessage());
        }
    }

    /**
     * Display student library profile
     */
    public function studentProfile($studentId)
    {
        $this->requireAuth();
        $schoolId = $this->getSchoolId();
        
        $student = Student::find($studentId);
        if (!$student || $student->school_id !== $schoolId) {
            $this->redirect('/library', 'Student not found');
            return;
        }
        
        $activeIssues = BookIssue::activeIssuesForStudent($studentId, $schoolId);
        $issueHistory = BookIssue::historyForStudent($studentId, $schoolId, 20);
        $activeReservations = BookReservation::activeReservationsForStudent($studentId, $schoolId);
        
        $librarySettings = LibrarySetting::getForSchool($schoolId);
        $remainingQuota = $librarySettings->getRemainingQuota($studentId);
        
        $data = [
            'student' => $student,
            'active_issues' => $activeIssues,
            'issue_history' => $issueHistory,
            'active_reservations' => $activeReservations,
            'remaining_quota' => $remainingQuota,
            'library_settings' => $librarySettings
        ];
        
        $this->view('library/student/profile', $data);
    }

    /**
     * Display library settings
     */
    public function settings()
    {
        $this->requireAuth(['admin']);
        $schoolId = $this->getSchoolId();
        
        $settings = LibrarySetting::getForSchool($schoolId);
        
        $data = [
            'settings' => $settings
        ];
        
        $this->view('library/settings/index', $data);
    }

    /**
     * Update library settings
     */
    public function updateSettings()
    {
        $this->requireAuth(['admin']);
        $this->requirePost();
        
        $schoolId = $this->getSchoolId();
        
        $settingsData = [
            'max_books_per_student' => (int) ($_POST['max_books_per_student'] ?? 3),
            'default_issue_days' => (int) ($_POST['default_issue_days'] ?? 14),
            'fine_per_day' => (float) ($_POST['fine_per_day'] ?? 1.00),
            'max_fine_amount' => (float) ($_POST['max_fine_amount'] ?? 100.00),
            'allow_renewals' => isset($_POST['allow_renewals']) ? 1 : 0,
            'max_renewals' => (int) ($_POST['max_renewals'] ?? 2),
            'renewal_days' => (int) ($_POST['renewal_days'] ?? 7),
            'reservation_expiry_days' => (int) ($_POST['reservation_expiry_days'] ?? 3),
            'overdue_reminder_days' => (int) ($_POST['overdue_reminder_days'] ?? 3)
        ];
        
        try {
            LibrarySetting::updateForSchool($schoolId, $settingsData);
            $this->redirect('/library/settings', 'Settings updated successfully');
        } catch (Exception $e) {
            $this->redirect('/library/settings', 'Error updating settings: ' . $e->getMessage());
        }
    }

    /**
     * Export library data
     */
    public function export()
    {
        $this->requireAuth(['admin', 'teacher']);
        $schoolId = $this->getSchoolId();
        
        $type = $_GET['type'] ?? 'books';
        $format = $_GET['format'] ?? 'csv';
        
        try {
            switch ($type) {
                case 'books':
                    $data = Book::exportData(['school_id' => $schoolId], $format);
                    $filename = 'books_' . date('Y-m-d');
                    break;
                case 'issues':
                    $data = BookIssue::exportData(['school_id' => $schoolId], $format);
                    $filename = 'book_issues_' . date('Y-m-d');
                    break;
                case 'reservations':
                    $data = BookReservation::exportData(['school_id' => $schoolId], $format);
                    $filename = 'book_reservations_' . date('Y-m-d');
                    break;
                default:
                    throw new Exception('Invalid export type');
            }
            
            $this->exportToCsv($data, $filename);
        } catch (Exception $e) {
            $this->redirect('/library', 'Error exporting data: ' . $e->getMessage());
        }
    }
}