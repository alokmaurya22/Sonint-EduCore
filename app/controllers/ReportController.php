<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Container;
use App\Services\ReportService;
use App\Models\SchoolClass;
use App\Models\Exam;

/**
 * Report Controller
 * Handles report generation, export, and scheduling
 */
class ReportController extends Controller
{
    private Auth $auth;
    private ReportService $reportService;

    public function __construct()
    {
        parent::__construct();
        $this->auth = Container::getInstance()->get(Auth::class);
        $this->reportService = new ReportService();
    }

    /**
     * Report dashboard
     */
    public function index()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $reportTypes = $this->reportService->getAvailableReportTypes();

        $this->view('reports/dashboard', [
            'title' => 'Reports Dashboard',
            'user' => $user,
            'reportTypes' => $reportTypes,
            'showNavbar' => true
        ]);
    }

    /**
     * Generate attendance report
     */
    public function attendanceReport()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $filters = [
                'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
                'end_date' => $_POST['end_date'] ?? date('Y-m-t'),
                'class_id' => $_POST['class_id'] ?? null,
                'student_id' => $_POST['student_id'] ?? null
            ];

            $format = $_POST['format'] ?? 'html';
            $reportData = $this->reportService->generateAttendanceReport($schoolId, $filters);

            if ($format === 'csv') {
                $this->reportService->exportToCsv($reportData, 'attendance_report.csv');
            } elseif ($format === 'pdf') {
                $pdfContent = $this->reportService->exportToPdf($reportData, 'attendance_report.pdf');
                echo $pdfContent;
                exit;
            } else {
                $this->view('reports/attendance', [
                    'title' => 'Attendance Report',
                    'user' => $user,
                    'reportData' => $reportData,
                    'filters' => $filters,
                    'showNavbar' => true
                ]);
                return;
            }
        }

        // Show report form
        $this->view('reports/attendance-form', [
            'title' => 'Generate Attendance Report',
            'user' => $user,
            'showNavbar' => true
        ]);
    }

    /**
     * Generate fee collection report
     */
    public function feeCollectionReport()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $filters = [
                'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
                'end_date' => $_POST['end_date'] ?? date('Y-m-t'),
                'fee_type' => $_POST['fee_type'] ?? null,
                'status' => $_POST['status'] ?? null
            ];

            $format = $_POST['format'] ?? 'html';
            $reportData = $this->reportService->generateFeeCollectionReport($schoolId, $filters);

            if ($format === 'csv') {
                $this->reportService->exportToCsv($reportData, 'fee_collection_report.csv');
            } elseif ($format === 'pdf') {
                $pdfContent = $this->reportService->exportToPdf($reportData, 'fee_collection_report.pdf');
                echo $pdfContent;
                exit;
            } else {
                $this->view('reports/fee-collection', [
                    'title' => 'Fee Collection Report',
                    'user' => $user,
                    'reportData' => $reportData,
                    'filters' => $filters,
                    'showNavbar' => true
                ]);
                return;
            }
        }

        // Show report form
        $this->view('reports/fee-collection-form', [
            'title' => 'Generate Fee Collection Report',
            'user' => $user,
            'showNavbar' => true
        ]);
    }

    /**
     * Generate exam performance report
     */
    public function examPerformanceReport()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $filters = [
                'exam_id' => $_POST['exam_id'] ?? null,
                'class_id' => $_POST['class_id'] ?? null,
                'subject' => $_POST['subject'] ?? null
            ];

            $format = $_POST['format'] ?? 'html';
            $reportData = $this->reportService->generateExamPerformanceReport($schoolId, $filters);

            if ($format === 'csv') {
                $this->reportService->exportToCsv($reportData, 'exam_performance_report.csv');
            } elseif ($format === 'pdf') {
                $pdfContent = $this->reportService->exportToPdf($reportData, 'exam_performance_report.pdf');
                echo $pdfContent;
                exit;
            } else {
                $this->view('reports/exam-performance', [
                    'title' => 'Exam Performance Report',
                    'user' => $user,
                    'reportData' => $reportData,
                    'filters' => $filters,
                    'showNavbar' => true
                ]);
                return;
            }
        }

        // Get available exams for the form
        $exams = Exam::where('school_id', $schoolId)
                    ->orderBy('exam_date', 'desc')
                    ->get();

        // Show report form
        $this->view('reports/exam-performance-form', [
            'title' => 'Generate Exam Performance Report',
            'user' => $user,
            'exams' => $exams,
            'showNavbar' => true
        ]);
    }

    /**
     * Generate student profile report
     */
    public function studentProfileReport()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $filters = [
                'class_id' => $_POST['class_id'] ?? null,
                'status' => $_POST['status'] ?? 'active'
            ];

            $format = $_POST['format'] ?? 'html';
            $reportData = $this->reportService->generateStudentProfileReport($schoolId, $filters);

            if ($format === 'csv') {
                $this->reportService->exportToCsv($reportData, 'student_profile_report.csv');
            } elseif ($format === 'pdf') {
                $pdfContent = $this->reportService->exportToPdf($reportData, 'student_profile_report.pdf');
                echo $pdfContent;
                exit;
            } else {
                $this->view('reports/student-profile', [
                    'title' => 'Student Profile Report',
                    'user' => $user,
                    'reportData' => $reportData,
                    'filters' => $filters,
                    'showNavbar' => true
                ]);
                return;
            }
        }

        // Show report form
        $this->view('reports/student-profile-form', [
            'title' => 'Generate Student Profile Report',
            'user' => $user,
            'showNavbar' => true
        ]);
    }

    /**
     * Generate library report
     */
    public function libraryReport()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $filters = [
                'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
                'end_date' => $_POST['end_date'] ?? date('Y-m-t')
            ];

            $format = $_POST['format'] ?? 'html';
            $reportData = $this->reportService->generateLibraryReport($schoolId, $filters);

            if ($format === 'csv') {
                $this->reportService->exportToCsv($reportData, 'library_report.csv');
            } elseif ($format === 'pdf') {
                $pdfContent = $this->reportService->exportToPdf($reportData, 'library_report.pdf');
                echo $pdfContent;
                exit;
            } else {
                $this->view('reports/library', [
                    'title' => 'Library Report',
                    'user' => $user,
                    'reportData' => $reportData,
                    'filters' => $filters,
                    'showNavbar' => true
                ]);
                return;
            }
        }

        // Show report form
        $this->view('reports/library-form', [
            'title' => 'Generate Library Report',
            'user' => $user,
            'showNavbar' => true
        ]);
    }

    /**
     * Comprehensive school report
     */
    public function comprehensiveReport()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $filters = [
                'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
                'end_date' => $_POST['end_date'] ?? date('Y-m-t')
            ];

            $format = $_POST['format'] ?? 'html';

            // Generate all reports
            $attendanceReport = $this->reportService->generateAttendanceReport($schoolId, $filters);
            $feeReport = $this->reportService->generateFeeCollectionReport($schoolId, $filters);
            $studentReport = $this->reportService->generateStudentProfileReport($schoolId, []);
            $libraryReport = $this->reportService->generateLibraryReport($schoolId, $filters);

            $comprehensiveData = [
                'title' => 'Comprehensive School Report',
                'period' => $filters['start_date'] . ' to ' . $filters['end_date'],
                'attendance' => $attendanceReport,
                'fees' => $feeReport,
                'students' => $studentReport,
                'library' => $libraryReport,
                'generated_at' => date('Y-m-d H:i:s')
            ];

            if ($format === 'pdf') {
                $pdfContent = $this->reportService->exportToPdf($comprehensiveData, 'comprehensive_report.pdf');
                echo $pdfContent;
                exit;
            } else {
                $this->view('reports/comprehensive', [
                    'title' => 'Comprehensive School Report',
                    'user' => $user,
                    'reportData' => $comprehensiveData,
                    'filters' => $filters,
                    'showNavbar' => true
                ]);
                return;
            }
        }

        // Show report form
        $this->view('reports/comprehensive-form', [
            'title' => 'Generate Comprehensive Report',
            'user' => $user,
            'showNavbar' => true
        ]);
    }

    /**
     * Schedule report generation
     */
    public function scheduleReport()
    {
        if (!$this->auth->check()) {
            $this->redirect('/login');
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $reportType = $_POST['report_type'];
            $frequency = $_POST['frequency']; // daily, weekly, monthly
            $email = $_POST['email'];
            $filters = $_POST['filters'] ?? [];

            $success = $this->reportService->scheduleReport($schoolId, $reportType, $filters, $frequency, $email);

            if ($success) {
                $this->json(['success' => true, 'message' => 'Report scheduled successfully']);
            } else {
                $this->json(['success' => false, 'message' => 'Failed to schedule report'], 400);
            }
        }

        $this->view('reports/schedule', [
            'title' => 'Schedule Reports',
            'user' => $user,
            'reportTypes' => $this->reportService->getAvailableReportTypes(),
            'showNavbar' => true
        ]);
    }

    /**
     * Quick export for dashboard widgets
     */
    public function quickExport()
    {
        if (!$this->auth->check()) {
            $this->json(['error' => 'Unauthorized'], 401);
        }

        $user = $this->auth->user();
        $schoolId = $user->school_id;
        $type = $_GET['type'] ?? '';
        $format = $_GET['format'] ?? 'csv';

        switch ($type) {
            case 'attendance':
                $reportData = $this->reportService->generateAttendanceReport($schoolId, [
                    'start_date' => date('Y-m-01'),
                    'end_date' => date('Y-m-t')
                ]);
                break;

            case 'fees':
                $reportData = $this->reportService->generateFeeCollectionReport($schoolId, [
                    'start_date' => date('Y-m-01'),
                    'end_date' => date('Y-m-t')
                ]);
                break;

            case 'students':
                $reportData = $this->reportService->generateStudentProfileReport($schoolId, []);
                break;

            case 'library':
                $reportData = $this->reportService->generateLibraryReport($schoolId, [
                    'start_date' => date('Y-m-01'),
                    'end_date' => date('Y-m-t')
                ]);
                break;

            default:
                $this->json(['error' => 'Invalid report type'], 400);
                return;
        }

        if ($format === 'csv') {
            $this->reportService->exportToCsv($reportData);
        } else {
            $this->json($reportData);
        }
    }
}