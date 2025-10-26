<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Container;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\Transaction;
use App\Models\Exam;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Homework;
use App\Models\Notice;
use App\Models\User;
use App\Models\School;
use App\Services\AnalyticsService;

/**
 * Dashboard Controller
 * Handles role-based dashboard views and data
 */
class DashboardController extends Controller
{
    private Auth $auth;
    private AnalyticsService $analyticsService;

    public function __construct()
    {
        parent::__construct();
        $this->auth = Container::getInstance()->get(Auth::class);
        $this->analyticsService = new AnalyticsService();
    }

    /**
     * Main dashboard route - redirects to role-specific dashboard
     */
    public function index()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        
        switch ($user->role) {
            case 'admin':
                return $this->adminDashboard();
            case 'teacher':
                return $this->teacherDashboard();
            case 'parent':
                return $this->parentDashboard();
            case 'student':
                return $this->studentDashboard();
            default:
                $this->error('Invalid user role');
        }
    }

    /**
     * Admin Dashboard
     */
    public function adminDashboard()
    {
        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get dashboard widgets data
        $widgets = $this->getAdminWidgets($schoolId);

        $this->view('dashboard/admin', [
            'title' => 'Admin Dashboard',
            'user' => $user,
            'widgets' => $widgets,
            'showNavbar' => true
        ]);
    }

    /**
     * Teacher Dashboard
     */
    public function teacherDashboard()
    {
        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get dashboard widgets data
        $widgets = $this->getTeacherWidgets($schoolId, $user->id);

        $this->view('dashboard/teacher', [
            'title' => 'Teacher Dashboard',
            'user' => $user,
            'widgets' => $widgets,
            'showNavbar' => true
        ]);
    }

    /**
     * Parent Dashboard
     */
    public function parentDashboard()
    {
        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get children data for parent
        $children = Student::where('guardian_email', $user->email)
                          ->where('school_id', $schoolId)
                          ->where('status', 'active')
                          ->get();

        // Get dashboard widgets data
        $widgets = $this->getParentWidgets($schoolId, $children);

        $this->view('dashboard/parent', [
            'title' => 'Parent Dashboard',
            'user' => $user,
            'children' => $children,
            'widgets' => $widgets,
            'showNavbar' => true
        ]);
    }

    /**
     * Student Dashboard
     */
    public function studentDashboard()
    {
        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get student profile
        $student = $user->student();
        if (!$student) {
            $this->error('Student profile not found');
        }

        // Get dashboard widgets data
        $widgets = $this->getStudentWidgets($schoolId, $student->id);

        $this->view('dashboard/student', [
            'title' => 'Student Dashboard',
            'user' => $user,
            'student' => $student,
            'widgets' => $widgets,
            'showNavbar' => true
        ]);
    }

    /**
     * Get widget data for admin dashboard
     */
    private function getAdminWidgets(int $schoolId): array
    {
        $widgets = [];

        // Student Statistics Widget
        $widgets['students'] = [
            'total' => Student::where('school_id', $schoolId)->where('status', 'active')->count(),
            'new_this_month' => Student::where('school_id', $schoolId)
                                     ->where('admission_date', '>=', date('Y-m-01'))
                                     ->count(),
            'by_gender' => [
                'male' => Student::where('school_id', $schoolId)->where('gender', 'male')->count(),
                'female' => Student::where('school_id', $schoolId)->where('gender', 'female')->count()
            ]
        ];

        // Fee Collection Widget
        $widgets['fees'] = [
            'total_collected' => Transaction::where('school_id', $schoolId)
                                          ->where('payment_status', 'success')
                                          ->sum('amount'),
            'pending_amount' => Fee::where('school_id', $schoolId)
                                  ->where('status', 'pending')
                                  ->sum('amount'),
            'this_month_collection' => Transaction::where('school_id', $schoolId)
                                                ->where('payment_status', 'success')
                                                ->where('created_at', '>=', date('Y-m-01'))
                                                ->sum('amount')
        ];

        // Attendance Widget
        $today = date('Y-m-d');
        $widgets['attendance'] = [
            'today_present' => Attendance::where('school_id', $schoolId)
                                        ->where('attendance_date', $today)
                                        ->where('status', 'present')
                                        ->count(),
            'today_absent' => Attendance::where('school_id', $schoolId)
                                       ->where('attendance_date', $today)
                                       ->where('status', 'absent')
                                       ->count(),
            'average_attendance' => $this->calculateAverageAttendance($schoolId)
        ];

        // Library Widget
        $widgets['library'] = [
            'total_books' => Book::where('school_id', $schoolId)->count(),
            'issued_books' => BookIssue::where('school_id', $schoolId)
                                     ->whereNull('return_date')
                                     ->count(),
            'overdue_books' => BookIssue::where('school_id', $schoolId)
                                      ->whereNull('return_date')
                                      ->where('due_date', '<', date('Y-m-d'))
                                      ->count()
        ];

        // Recent Activities Widget
        $widgets['recent_activities'] = $this->getRecentActivities($schoolId);

        return $widgets;
    }

    /**
     * Get widget data for teacher dashboard
     */
    private function getTeacherWidgets(int $schoolId, int $teacherId): array
    {
        $widgets = [];

        // My Classes Widget (simplified - would need class-teacher relationship)
        $widgets['classes'] = [
            'total_students' => Student::where('school_id', $schoolId)->where('status', 'active')->count(),
            'present_today' => Attendance::where('school_id', $schoolId)
                                        ->where('attendance_date', date('Y-m-d'))
                                        ->where('status', 'present')
                                        ->count()
        ];

        // Homework Widget
        $widgets['homework'] = [
            'pending_assignments' => Homework::where('school_id', $schoolId)
                                            ->where('created_by', $teacherId)
                                            ->where('due_date', '>=', date('Y-m-d'))
                                            ->count(),
            'overdue_assignments' => Homework::where('school_id', $schoolId)
                                            ->where('created_by', $teacherId)
                                            ->where('due_date', '<', date('Y-m-d'))
                                            ->count()
        ];

        // Exams Widget
        $widgets['exams'] = [
            'upcoming_exams' => Exam::where('school_id', $schoolId)
                                  ->where('exam_date', '>=', date('Y-m-d'))
                                  ->count(),
            'pending_results' => Exam::where('school_id', $schoolId)
                                   ->where('exam_date', '<', date('Y-m-d'))
                                   ->whereNull('results_published_at')
                                   ->count()
        ];

        return $widgets;
    }

    /**
     * Get widget data for parent dashboard
     */
    private function getParentWidgets(int $schoolId, array $children): array
    {
        $widgets = [];
        $childrenIds = array_column($children, 'id');

        if (empty($childrenIds)) {
            return $widgets;
        }

        // Children's Attendance Widget
        $widgets['attendance'] = [];
        foreach ($children as $child) {
            $widgets['attendance'][$child['id']] = [
                'name' => $child['first_name'] . ' ' . $child['last_name'],
                'this_month_percentage' => $this->calculateStudentAttendancePercentage($child['id'], date('Y-m'))
            ];
        }

        // Fee Status Widget
        $widgets['fees'] = [];
        foreach ($children as $child) {
            $pendingFees = Fee::where('student_id', $child['id'])
                             ->where('status', 'pending')
                             ->sum('amount');
            
            $widgets['fees'][$child['id']] = [
                'name' => $child['first_name'] . ' ' . $child['last_name'],
                'pending_amount' => $pendingFees
            ];
        }

        // Recent Homework Widget
        $widgets['homework'] = Homework::where('school_id', $schoolId)
                                     ->where('created_at', '>=', date('Y-m-d', strtotime('-7 days')))
                                     ->orderBy('created_at', 'desc')
                                     ->limit(5)
                                     ->get();

        // Recent Notices Widget
        $widgets['notices'] = Notice::where('school_id', $schoolId)
                                   ->where('created_at', '>=', date('Y-m-d', strtotime('-7 days')))
                                   ->orderBy('created_at', 'desc')
                                   ->limit(5)
                                   ->get();

        return $widgets;
    }

    /**
     * Get widget data for student dashboard
     */
    private function getStudentWidgets(int $schoolId, int $studentId): array
    {
        $widgets = [];

        // My Attendance Widget
        $widgets['attendance'] = [
            'this_month_percentage' => $this->calculateStudentAttendancePercentage($studentId, date('Y-m')),
            'total_present' => Attendance::where('student_id', $studentId)
                                        ->where('status', 'present')
                                        ->count(),
            'total_absent' => Attendance::where('student_id', $studentId)
                                       ->where('status', 'absent')
                                       ->count()
        ];

        // My Fees Widget
        $widgets['fees'] = [
            'pending_amount' => Fee::where('student_id', $studentId)
                                  ->where('status', 'pending')
                                  ->sum('amount'),
            'paid_this_month' => Transaction::join('fees', 'transactions.fee_id', '=', 'fees.id')
                                           ->where('fees.student_id', $studentId)
                                           ->where('transactions.payment_status', 'success')
                                           ->where('transactions.created_at', '>=', date('Y-m-01'))
                                           ->sum('transactions.amount')
        ];

        // My Library Books Widget
        $widgets['library'] = [
            'issued_books' => BookIssue::where('student_id', $studentId)
                                     ->whereNull('return_date')
                                     ->count(),
            'overdue_books' => BookIssue::where('student_id', $studentId)
                                      ->whereNull('return_date')
                                      ->where('due_date', '<', date('Y-m-d'))
                                      ->count()
        ];

        // Recent Homework Widget
        $widgets['homework'] = Homework::where('school_id', $schoolId)
                                     ->where('created_at', '>=', date('Y-m-d', strtotime('-7 days')))
                                     ->orderBy('created_at', 'desc')
                                     ->limit(5)
                                     ->get();

        // Recent Exam Results Widget
        $widgets['exam_results'] = Exam::where('school_id', $schoolId)
                                      ->whereNotNull('results_published_at')
                                      ->orderBy('results_published_at', 'desc')
                                      ->limit(3)
                                      ->get();

        return $widgets;
    }

    /**
     * Calculate average attendance for school
     */
    private function calculateAverageAttendance(int $schoolId): float
    {
        $totalAttendance = Attendance::where('school_id', $schoolId)
                                   ->where('attendance_date', '>=', date('Y-m-01'))
                                   ->count();
        
        $presentAttendance = Attendance::where('school_id', $schoolId)
                                     ->where('attendance_date', '>=', date('Y-m-01'))
                                     ->where('status', 'present')
                                     ->count();

        return $totalAttendance > 0 ? round(($presentAttendance / $totalAttendance) * 100, 2) : 0;
    }

    /**
     * Calculate student attendance percentage for a specific month
     */
    private function calculateStudentAttendancePercentage(int $studentId, string $month): float
    {
        $monthStart = $month . '-01';
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        $totalAttendance = Attendance::where('student_id', $studentId)
                                   ->whereBetween('attendance_date', [$monthStart, $monthEnd])
                                   ->count();
        
        $presentAttendance = Attendance::where('student_id', $studentId)
                                     ->whereBetween('attendance_date', [$monthStart, $monthEnd])
                                     ->where('status', 'present')
                                     ->count();

        return $totalAttendance > 0 ? round(($presentAttendance / $totalAttendance) * 100, 2) : 0;
    }

    /**
     * Get recent activities for admin dashboard
     */
    private function getRecentActivities(int $schoolId): array
    {
        $activities = [];

        // Recent student admissions
        $recentStudents = Student::where('school_id', $schoolId)
                                ->where('admission_date', '>=', date('Y-m-d', strtotime('-7 days')))
                                ->orderBy('admission_date', 'desc')
                                ->limit(5)
                                ->get();

        foreach ($recentStudents as $student) {
            $activities[] = [
                'type' => 'student_admission',
                'message' => "New student {$student['first_name']} {$student['last_name']} admitted",
                'date' => $student['admission_date'],
                'icon' => 'fas fa-user-plus',
                'color' => 'success'
            ];
        }

        // Recent fee payments
        $recentPayments = Transaction::where('school_id', $schoolId)
                                   ->where('payment_status', 'success')
                                   ->where('created_at', '>=', date('Y-m-d', strtotime('-7 days')))
                                   ->orderBy('created_at', 'desc')
                                   ->limit(5)
                                   ->get();

        foreach ($recentPayments as $payment) {
            $activities[] = [
                'type' => 'fee_payment',
                'message' => "Fee payment of ₹{$payment['amount']} received",
                'date' => $payment['created_at'],
                'icon' => 'fas fa-rupee-sign',
                'color' => 'info'
            ];
        }

        // Sort activities by date
        usort($activities, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        return array_slice($activities, 0, 10);
    }

    /**
     * AJAX endpoint to get widget data
     */
    public function getWidgetData()
    {
        if (!$this->auth->check()) {
            $this->json(['error' => 'Unauthorized'], 401);
        }

        $user = $this->auth->user();
        $widgetType = $_GET['widget'] ?? '';
        $schoolId = $user->school_id;

        switch ($widgetType) {
            case 'attendance_chart':
                $this->json($this->analyticsService->getAttendanceTrends($schoolId));
                break;
            
            case 'fee_collection_chart':
                $this->json($this->analyticsService->getFeeCollectionTrends($schoolId));
                break;
            
            case 'student_strength_chart':
                $data = $this->analyticsService->getStudentStrengthAnalytics($schoolId);
                $this->json($data['gender']);
                break;
            
            case 'class_strength_chart':
                $data = $this->analyticsService->getStudentStrengthAnalytics($schoolId);
                $this->json($data['class_strength']);
                break;
            
            case 'exam_performance_chart':
                $examId = $_GET['exam_id'] ?? null;
                $data = $this->analyticsService->getExamPerformanceAnalytics($schoolId, $examId);
                $this->json($data['subject_performance']);
                break;
            
            case 'student_attendance_chart':
                $studentId = $_GET['student_id'] ?? null;
                if ($studentId) {
                    $this->json($this->analyticsService->getStudentAttendanceAnalytics($studentId));
                } else {
                    $this->json(['error' => 'Student ID required'], 400);
                }
                break;
            
            case 'real_time_stats':
                $this->json($this->analyticsService->getRealTimeStats($schoolId));
                break;
            
            default:
                $this->json(['error' => 'Invalid widget type'], 400);
        }
    }


}