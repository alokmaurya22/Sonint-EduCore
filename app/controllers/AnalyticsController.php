<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Container;
use App\Services\AnalyticsService;
use App\Models\Student;
use App\Models\Exam;
use App\Models\SchoolClass;

/**
 * Analytics Controller
 * Handles advanced analytics and reporting features
 */
class AnalyticsController extends Controller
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
     * Main analytics dashboard
     */
    public function index()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get comprehensive analytics data
        $analytics = $this->analyticsService->getDashboardAnalytics($schoolId);
        $realTimeStats = $this->analyticsService->getRealTimeStats($schoolId);

        $this->view('analytics/dashboard', [
            'title' => 'Analytics Dashboard',
            'user' => $user,
            'analytics' => $analytics,
            'realTimeStats' => $realTimeStats,
            'showNavbar' => true
        ]);
    }

    /**
     * Attendance analytics page
     */
    public function attendance()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get attendance trends for different periods
        $trends30Days = $this->analyticsService->getAttendanceTrends($schoolId, 30);
        $trends7Days = $this->analyticsService->getAttendanceTrends($schoolId, 7);

        $this->view('analytics/attendance', [
            'title' => 'Attendance Analytics',
            'user' => $user,
            'trends30Days' => $trends30Days,
            'trends7Days' => $trends7Days,
            'showNavbar' => true
        ]);
    }

    /**
     * Fee collection analytics page
     */
    public function feeCollection()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get fee collection trends
        $trends12Months = $this->analyticsService->getFeeCollectionTrends($schoolId, 12);
        $trends6Months = $this->analyticsService->getFeeCollectionTrends($schoolId, 6);

        $this->view('analytics/fee-collection', [
            'title' => 'Fee Collection Analytics',
            'user' => $user,
            'trends12Months' => $trends12Months,
            'trends6Months' => $trends6Months,
            'showNavbar' => true
        ]);
    }

    /**
     * Student performance analytics page
     */
    public function studentPerformance()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        // Get exam performance data
        $examPerformance = $this->analyticsService->getExamPerformanceAnalytics($schoolId);
        $studentStrength = $this->analyticsService->getStudentStrengthAnalytics($schoolId);

        // Get available exams for filtering
        $exams = Exam::where('school_id', $schoolId)
                    ->orderBy('exam_date', 'desc')
                    ->limit(10)
                    ->get();

        $this->view('analytics/student-performance', [
            'title' => 'Student Performance Analytics',
            'user' => $user,
            'examPerformance' => $examPerformance,
            'studentStrength' => $studentStrength,
            'exams' => $exams,
            'showNavbar' => true
        ]);
    }

    /**
     * Get analytics data via AJAX
     */
    public function getAnalyticsData()
    {
        if (!$this->auth->check()) {
            $this->json(['error' => 'Unauthorized'], 401);
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;
        $type = $_GET['type'] ?? '';
        $period = $_GET['period'] ?? '';
        $examId = $_GET['exam_id'] ?? null;
        $studentId = $_GET['student_id'] ?? null;

        switch ($type) {
            case 'attendance_trends':
                $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : 90);
                $this->json($this->analyticsService->getAttendanceTrends($schoolId, $days));
                break;

            case 'fee_collection_trends':
                $months = $period === '6months' ? 6 : ($period === '12months' ? 12 : 24);
                $this->json($this->analyticsService->getFeeCollectionTrends($schoolId, $months));
                break;

            case 'student_strength':
                $this->json($this->analyticsService->getStudentStrengthAnalytics($schoolId));
                break;

            case 'exam_performance':
                $this->json($this->analyticsService->getExamPerformanceAnalytics($schoolId, $examId));
                break;

            case 'student_attendance':
                if ($studentId) {
                    $months = $period === '3months' ? 3 : ($period === '6months' ? 6 : 12);
                    $this->json($this->analyticsService->getStudentAttendanceAnalytics($studentId, $months));
                } else {
                    $this->json(['error' => 'Student ID required'], 400);
                }
                break;

            case 'student_fees':
                if ($studentId) {
                    $months = $period === '6months' ? 6 : ($period === '12months' ? 12 : 24);
                    $this->json($this->analyticsService->getStudentFeeAnalytics($studentId, $months));
                } else {
                    $this->json(['error' => 'Student ID required'], 400);
                }
                break;

            case 'real_time_stats':
                $this->json($this->analyticsService->getRealTimeStats($schoolId));
                break;

            default:
                $this->json(['error' => 'Invalid analytics type'], 400);
        }
    }

    /**
     * Export analytics data
     */
    public function exportData()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;
        $type = $_GET['type'] ?? '';
        $format = $_GET['format'] ?? 'json';

        $data = [];

        switch ($type) {
            case 'attendance':
                $data = $this->analyticsService->getAttendanceTrends($schoolId, 30);
                break;
            case 'fees':
                $data = $this->analyticsService->getFeeCollectionTrends($schoolId, 12);
                break;
            case 'performance':
                $data = $this->analyticsService->getExamPerformanceAnalytics($schoolId);
                break;
            default:
                $this->json(['error' => 'Invalid export type'], 400);
        }

        if ($format === 'csv') {
            $this->exportToCsv($data, $type);
        } else {
            $this->json($data);
        }
    }

    /**
     * Export data to CSV format
     */
    private function exportToCsv(array $data, string $type)
    {
        $filename = $type . '_analytics_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Write headers based on data type
        if ($type === 'attendance' && isset($data['labels'])) {
            fputcsv($output, array_merge(['Date'], array_column($data['datasets'], 'label')));
            
            for ($i = 0; $i < count($data['labels']); $i++) {
                $row = [$data['labels'][$i]];
                foreach ($data['datasets'] as $dataset) {
                    $row[] = $dataset['data'][$i] ?? 0;
                }
                fputcsv($output, $row);
            }
        } elseif ($type === 'fees' && isset($data['labels'])) {
            fputcsv($output, array_merge(['Month'], array_column($data['datasets'], 'label')));
            
            for ($i = 0; $i < count($data['labels']); $i++) {
                $row = [$data['labels'][$i]];
                foreach ($data['datasets'] as $dataset) {
                    $row[] = $dataset['data'][$i] ?? 0;
                }
                fputcsv($output, $row);
            }
        } else {
            fputcsv($output, ['Error', 'Invalid data format for CSV export']);
        }
        
        fclose($output);
        exit;
    }
}