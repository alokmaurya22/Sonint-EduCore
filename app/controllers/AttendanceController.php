<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Auth;
use App\Models\Attendance;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\User;

/**
 * Attendance Controller
 * Handles student and staff attendance management
 */
class AttendanceController extends Controller
{
    /**
     * Display attendance dashboard
     */
    public function index(Request $request)
    {
        $this->requireAuth();
        
        $schoolId = Auth::user()->school_id;
        $date = $request->get('date', date('Y-m-d'));
        
        // Get attendance summary
        $studentSummary = Attendance::getAttendanceSummary($schoolId, $date);
        $staffSummary = $this->getStaffAttendanceSummary($schoolId, $date);
        
        // Get classes for dropdown
        $classes = SchoolClass::where('school_id', $schoolId)->get();
        
        return $this->view('attendance/index', [
            'studentSummary' => $studentSummary,
            'staffSummary' => $staffSummary,
            'classes' => $classes,
            'selectedDate' => $date
        ]);
    }

    /**
     * Display daily register for students
     */
    public function studentRegister(Request $request)
    {
        $this->requireAuth();
        
        $classId = $request->get('class_id');
        $date = $request->get('date', date('Y-m-d'));
        
        if (!$classId) {
            return $this->redirect('/attendance?error=class_required');
        }
        
        $class = SchoolClass::find($classId);
        if (!$class || $class->school_id !== Auth::user()->school_id) {
            return $this->redirect('/attendance?error=invalid_class');
        }
        
        // Get daily register
        $register = Attendance::getDailyRegister($classId, $date);
        
        return $this->view('attendance/student-register', [
            'class' => $class,
            'register' => $register,
            'date' => $date
        ]);
    }

    /**
     * Display daily register for staff
     */
    public function staffRegister(Request $request)
    {
        $this->requireAuth();
        $this->requireRole(['admin']);
        
        $schoolId = Auth::user()->school_id;
        $date = $request->get('date', date('Y-m-d'));
        
        // Get staff attendance for date
        $register = StaffAttendance::getStaffAttendanceForDate($date, $schoolId);
        
        return $this->view('attendance/staff-register', [
            'register' => $register,
            'date' => $date
        ]);
    }

    /**
     * Mark student attendance
     */
    public function markStudentAttendance(Request $request)
    {
        $this->requireAuth();
        
        try {
            $data = $request->validate([
                'student_id' => 'required|integer',
                'date' => 'required|date',
                'status' => 'required|in:present,absent,leave,late',
                'remarks' => 'nullable|string|max:255'
            ]);
            
            // Verify student belongs to user's school
            $student = Student::find($data['student_id']);
            if (!$student || $student->school_id !== Auth::user()->school_id) {
                return $this->jsonError('Invalid student', 403);
            }
            
            $attendance = Attendance::markAttendance(
                $data['student_id'],
                $data['date'],
                $data['status'],
                Auth::id(),
                $data['remarks']
            );
            
            return $this->jsonSuccess([
                'message' => 'Attendance marked successfully',
                'attendance' => $attendance,
                'color_code' => Attendance::getStatusColorCode($data['status'])
            ]);
            
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Mark staff attendance
     */
    public function markStaffAttendance(Request $request)
    {
        $this->requireAuth();
        $this->requireRole(['admin']);
        
        try {
            $data = $request->validate([
                'staff_id' => 'required|integer',
                'date' => 'required|date',
                'status' => 'required|in:present,absent,leave,late,half_day',
                'check_in_time' => 'nullable|string',
                'check_out_time' => 'nullable|string',
                'remarks' => 'nullable|string|max:255'
            ]);
            
            // Verify staff belongs to user's school
            $staff = User::find($data['staff_id']);
            if (!$staff || $staff->school_id !== Auth::user()->school_id) {
                return $this->jsonError('Invalid staff member', 403);
            }
            
            $attendance = StaffAttendance::markAttendance(
                $data['staff_id'],
                $data['date'],
                $data['status'],
                Auth::id(),
                $data['check_in_time'],
                $data['check_out_time'],
                $data['remarks']
            );
            
            return $this->jsonSuccess([
                'message' => 'Staff attendance marked successfully',
                'attendance' => $attendance
            ]);
            
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Bulk mark student attendance
     */
    public function bulkMarkStudentAttendance(Request $request)
    {
        $this->requireAuth();
        
        try {
            $data = $request->validate([
                'attendance_data' => 'required|array',
                'attendance_data.*.student_id' => 'required|integer',
                'attendance_data.*.status' => 'required|in:present,absent,leave,late',
                'attendance_data.*.remarks' => 'nullable|string|max:255',
                'date' => 'required|date'
            ]);
            
            // Add date to each attendance record
            foreach ($data['attendance_data'] as &$record) {
                $record['date'] = $data['date'];
            }
            
            $results = Attendance::bulkMarkAttendance($data['attendance_data'], Auth::id());
            
            $successCount = count(array_filter($results, fn($r) => $r['success']));
            $totalCount = count($results);
            
            return $this->jsonSuccess([
                'message' => "Attendance marked for {$successCount}/{$totalCount} students",
                'results' => $results
            ]);
            
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Upload CSV for bulk attendance
     */
    public function uploadCsv(Request $request)
    {
        $this->requireAuth();
        
        try {
            // Validate file upload
            if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                return $this->jsonError('No file uploaded or upload error occurred');
            }
            
            $file = $_FILES['csv_file'];
            
            // Validate file type
            $allowedTypes = ['text/csv', 'application/csv', 'text/plain'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $allowedTypes) && !str_ends_with($file['name'], '.csv')) {
                return $this->jsonError('Invalid file type. Please upload a CSV file.');
            }
            
            // Validate file size (max 5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                return $this->jsonError('File too large. Maximum size is 5MB.');
            }
            
            $date = $request->get('date', date('Y-m-d'));
            $results = $this->processCsvFile($file['tmp_name'], $date);
            
            return $this->jsonSuccess([
                'message' => 'CSV processed successfully',
                'results' => $results
            ]);
            
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Get attendance analytics data
     */
    public function getAnalytics(Request $request)
    {
        $this->requireAuth();
        
        $schoolId = Auth::user()->school_id;
        $period = $request->get('period', 'week'); // week, month, year
        $classId = $request->get('class_id');
        
        try {
            $analytics = $this->generateAnalytics($schoolId, $period, $classId);
            return $this->jsonSuccess($analytics);
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Generate monthly attendance report
     */
    public function monthlyReport(Request $request)
    {
        $this->requireAuth();
        
        $schoolId = Auth::user()->school_id;
        $month = $request->get('month', date('Y-m'));
        $classId = $request->get('class_id');
        
        try {
            $report = $this->generateMonthlyReport($schoolId, $month, $classId);
            return $this->view('attendance/monthly-report', [
                'report' => $report,
                'month' => $month,
                'classId' => $classId,
                'classes' => SchoolClass::where('school_id', $schoolId)->get()
            ]);
        } catch (\Exception $e) {
            return $this->redirect('/attendance?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Get detailed attendance analytics
     */
    public function detailedAnalytics(Request $request)
    {
        $this->requireAuth();
        
        $schoolId = Auth::user()->school_id;
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));
        $classId = $request->get('class_id');
        
        try {
            $analytics = $this->generateDetailedAnalytics($schoolId, $startDate, $endDate, $classId);
            return $this->jsonSuccess($analytics);
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Export attendance report
     */
    public function exportReport(Request $request)
    {
        $this->requireAuth();
        
        $schoolId = Auth::user()->school_id;
        $format = $request->get('format', 'csv'); // csv, pdf
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $classId = $request->get('class_id');
        $reportType = $request->get('report_type', 'detailed'); // detailed, summary, monthly
        
        try {
            if ($format === 'csv') {
                return $this->exportCsvReport($schoolId, $startDate, $endDate, $classId, $reportType);
            } else {
                return $this->exportPdfReport($schoolId, $startDate, $endDate, $classId, $reportType);
            }
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage());
        }
    }

    /**
     * Process CSV file for bulk attendance upload
     */
    private function processCsvFile(string $filePath, string $date): array
    {
        $results = [
            'total_rows' => 0,
            'successful' => 0,
            'failed' => 0,
            'errors' => []
        ];
        
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \Exception('Could not open CSV file');
        }
        
        // Read header row
        $header = fgetcsv($handle);
        if (!$header || !$this->validateCsvHeader($header)) {
            fclose($handle);
            throw new \Exception('Invalid CSV format. Expected columns: admission_number, status, remarks');
        }
        
        $schoolId = Auth::user()->school_id;
        $markedBy = Auth::id();
        
        while (($row = fgetcsv($handle)) !== false) {
            $results['total_rows']++;
            
            if (count($row) < 2) {
                $results['failed']++;
                $results['errors'][] = "Row {$results['total_rows']}: Insufficient columns";
                continue;
            }
            
            $admissionNumber = trim($row[0]);
            $status = trim(strtolower($row[1]));
            $remarks = isset($row[2]) ? trim($row[2]) : '';
            
            // Validate status
            if (!in_array($status, ['present', 'absent', 'leave', 'late'])) {
                $results['failed']++;
                $results['errors'][] = "Row {$results['total_rows']}: Invalid status '{$status}'";
                continue;
            }
            
            // Find student by admission number
            $student = Student::where('admission_number', $admissionNumber)
                             ->where('school_id', $schoolId)
                             ->where('status', 'active')
                             ->first();
            
            if (!$student) {
                $results['failed']++;
                $results['errors'][] = "Row {$results['total_rows']}: Student not found with admission number '{$admissionNumber}'";
                continue;
            }
            
            try {
                Attendance::markAttendance($student->id, $date, $status, $markedBy, $remarks);
                $results['successful']++;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = "Row {$results['total_rows']}: {$e->getMessage()}";
            }
        }
        
        fclose($handle);
        return $results;
    }

    /**
     * Validate CSV header format
     */
    private function validateCsvHeader(array $header): bool
    {
        $expectedColumns = ['admission_number', 'status', 'remarks'];
        $normalizedHeader = array_map('strtolower', array_map('trim', $header));
        
        return count(array_intersect($expectedColumns, $normalizedHeader)) >= 2;
    }

    /**
     * Generate attendance analytics
     */
    private function generateAnalytics(int $schoolId, string $period, ?int $classId = null): array
    {
        $endDate = date('Y-m-d');
        
        switch ($period) {
            case 'week':
                $startDate = date('Y-m-d', strtotime('-7 days'));
                break;
            case 'month':
                $startDate = date('Y-m-d', strtotime('-30 days'));
                break;
            case 'year':
                $startDate = date('Y-m-d', strtotime('-365 days'));
                break;
            default:
                $startDate = date('Y-m-d', strtotime('-7 days'));
        }
        
        // Get daily attendance trends
        $trends = Attendance::getAttendanceTrends($schoolId, $startDate, $endDate, $classId);
        
        // Get status distribution
        $distribution = Attendance::getStatusDistribution($schoolId, $startDate, $endDate, $classId);
        
        // Get class-wise summary
        $classSummary = Attendance::getClassWiseSummary($schoolId, $startDate, $endDate);
        
        return [
            'period' => $period,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'trends' => $trends,
            'distribution' => $distribution,
            'class_summary' => $classSummary
        ];
    }

    /**
     * Generate monthly attendance report
     */
    private function generateMonthlyReport(int $schoolId, string $month, ?int $classId = null): array
    {
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));
        
        // Get all students for the class/school
        $studentsQuery = Student::where('school_id', $schoolId)
                               ->where('status', 'active');
        
        if ($classId) {
            $studentsQuery->where('class_id', $classId);
        }
        
        $students = $studentsQuery->get();
        
        // Get attendance data for the month
        $attendanceData = Attendance::getMonthlyAttendanceData($schoolId, $startDate, $endDate, $classId);
        
        // Generate working days for the month
        $workingDays = $this->getWorkingDaysInMonth($startDate, $endDate);
        
        $report = [
            'month' => $month,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'working_days' => count($workingDays),
            'students' => [],
            'class_summary' => []
        ];
        
        foreach ($students as $student) {
            $studentAttendance = array_filter($attendanceData, fn($a) => $a->student_id == $student->id);
            
            $stats = [
                'student' => $student,
                'total_days' => count($workingDays),
                'present' => 0,
                'absent' => 0,
                'leave' => 0,
                'late' => 0,
                'not_marked' => 0,
                'attendance_percentage' => 0,
                'daily_records' => []
            ];
            
            // Process each working day
            foreach ($workingDays as $date) {
                $dayRecord = array_filter($studentAttendance, fn($a) => $a->attendance_date == $date);
                $dayRecord = reset($dayRecord);
                
                if ($dayRecord) {
                    $status = $dayRecord->status;
                    $stats[$status]++;
                    $stats['daily_records'][$date] = [
                        'status' => $status,
                        'remarks' => $dayRecord->remarks
                    ];
                } else {
                    $stats['not_marked']++;
                    $stats['daily_records'][$date] = [
                        'status' => 'not_marked',
                        'remarks' => null
                    ];
                }
            }
            
            // Calculate attendance percentage
            $totalMarked = $stats['present'] + $stats['absent'] + $stats['leave'] + $stats['late'];
            if ($totalMarked > 0) {
                $stats['attendance_percentage'] = round(($stats['present'] / $totalMarked) * 100, 2);
            }
            
            $report['students'][] = $stats;
        }
        
        // Generate class summary if multiple classes
        if (!$classId) {
            $report['class_summary'] = $this->generateClassSummaryForMonth($schoolId, $startDate, $endDate);
        }
        
        return $report;
    }

    /**
     * Generate detailed analytics
     */
    private function generateDetailedAnalytics(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        // Get basic analytics
        $basicAnalytics = $this->generateAnalytics($schoolId, 'custom', $classId);
        
        // Get additional detailed metrics
        $detailedMetrics = [
            'attendance_by_day_of_week' => Attendance::getAttendanceByDayOfWeek($schoolId, $startDate, $endDate, $classId),
            'monthly_comparison' => Attendance::getMonthlyComparison($schoolId, $startDate, $endDate, $classId),
            'student_performance_ranking' => Attendance::getStudentPerformanceRanking($schoolId, $startDate, $endDate, $classId),
            'low_attendance_students' => Attendance::getLowAttendanceStudents($schoolId, $startDate, $endDate, $classId, 75),
            'perfect_attendance_students' => Attendance::getPerfectAttendanceStudents($schoolId, $startDate, $endDate, $classId)
        ];
        
        return array_merge($basicAnalytics, $detailedMetrics);
    }

    /**
     * Export CSV report
     */
    private function exportCsvReport(int $schoolId, string $startDate, string $endDate, ?int $classId = null, string $reportType = 'detailed')
    {
        $filename = "attendance_{$reportType}_report_{$startDate}_to_{$endDate}.csv";
        
        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        
        $output = fopen('php://output', 'w');
        
        switch ($reportType) {
            case 'summary':
                $this->exportSummaryCsv($output, $schoolId, $startDate, $endDate, $classId);
                break;
            case 'monthly':
                $this->exportMonthlyCsv($output, $schoolId, $startDate, $endDate, $classId);
                break;
            default:
                $this->exportDetailedCsv($output, $schoolId, $startDate, $endDate, $classId);
        }
        
        fclose($output);
        exit;
    }

    /**
     * Export detailed CSV
     */
    private function exportDetailedCsv($output, int $schoolId, string $startDate, string $endDate, ?int $classId = null)
    {
        // Write header
        fputcsv($output, [
            'Date',
            'Admission Number',
            'Student Name',
            'Class',
            'Status',
            'Remarks',
            'Marked By'
        ]);
        
        // Get attendance records
        $records = Attendance::getReportData($schoolId, $startDate, $endDate, $classId);
        
        foreach ($records as $record) {
            fputcsv($output, [
                $record->attendance_date,
                $record->admission_number,
                $record->student_name,
                $record->class_name,
                $record->status,
                $record->remarks,
                $record->marked_by_name
            ]);
        }
    }

    /**
     * Export summary CSV
     */
    private function exportSummaryCsv($output, int $schoolId, string $startDate, string $endDate, ?int $classId = null)
    {
        // Write header
        fputcsv($output, [
            'Admission Number',
            'Student Name',
            'Class',
            'Total Days',
            'Present',
            'Absent',
            'Leave',
            'Late',
            'Attendance %'
        ]);
        
        // Get summary data
        $summaryData = Attendance::getStudentAttendanceSummary($schoolId, $startDate, $endDate, $classId);
        
        foreach ($summaryData as $record) {
            fputcsv($output, [
                $record->admission_number,
                $record->student_name,
                $record->class_name,
                $record->total_days,
                $record->present,
                $record->absent,
                $record->leave,
                $record->late,
                $record->attendance_percentage
            ]);
        }
    }

    /**
     * Export monthly CSV
     */
    private function exportMonthlyCsv($output, int $schoolId, string $startDate, string $endDate, ?int $classId = null)
    {
        $month = date('Y-m', strtotime($startDate));
        $monthlyReport = $this->generateMonthlyReport($schoolId, $month, $classId);
        
        // Write header with dates
        $workingDays = $this->getWorkingDaysInMonth($startDate, $endDate);
        $header = ['Admission Number', 'Student Name', 'Class'];
        
        foreach ($workingDays as $date) {
            $header[] = date('d', strtotime($date));
        }
        
        $header = array_merge($header, ['Present', 'Absent', 'Leave', 'Late', 'Attendance %']);
        fputcsv($output, $header);
        
        // Write student data
        foreach ($monthlyReport['students'] as $studentData) {
            $row = [
                $studentData['student']->admission_number,
                $studentData['student']->first_name . ' ' . $studentData['student']->last_name,
                $studentData['student']->class->name ?? 'N/A'
            ];
            
            // Add daily attendance
            foreach ($workingDays as $date) {
                $status = $studentData['daily_records'][$date]['status'] ?? 'not_marked';
                $row[] = $this->getStatusSymbol($status);
            }
            
            // Add summary
            $row = array_merge($row, [
                $studentData['present'],
                $studentData['absent'],
                $studentData['leave'],
                $studentData['late'],
                $studentData['attendance_percentage'] . '%'
            ]);
            
            fputcsv($output, $row);
        }
    }

    /**
     * Get working days in month (excluding weekends)
     */
    private function getWorkingDaysInMonth(string $startDate, string $endDate): array
    {
        $workingDays = [];
        $current = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        
        while ($current <= $end) {
            // Skip weekends (Saturday = 6, Sunday = 0)
            $dayOfWeek = (int)$current->format('w');
            if ($dayOfWeek !== 0 && $dayOfWeek !== 6) {
                $workingDays[] = $current->format('Y-m-d');
            }
            $current->add(new \DateInterval('P1D'));
        }
        
        return $workingDays;
    }

    /**
     * Generate class summary for month
     */
    private function generateClassSummaryForMonth(int $schoolId, string $startDate, string $endDate): array
    {
        $classes = SchoolClass::where('school_id', $schoolId)->get();
        $summary = [];
        
        foreach ($classes as $class) {
            $classStats = Attendance::getClassAttendanceStats($schoolId, $startDate, $endDate, $class->id);
            $summary[] = [
                'class' => $class,
                'stats' => $classStats
            ];
        }
        
        return $summary;
    }

    /**
     * Get status symbol for CSV export
     */
    private function getStatusSymbol(string $status): string
    {
        $symbols = [
            'present' => 'P',
            'absent' => 'A',
            'leave' => 'L',
            'late' => 'T',
            'not_marked' => '-'
        ];
        
        return $symbols[$status] ?? '-';
    }

    /**
     * Export PDF report (placeholder - would need PDF library)
     */
    private function exportPdfReport(int $schoolId, string $startDate, string $endDate, ?int $classId = null)
    {
        // For now, return error - PDF export would require additional library
        throw new \Exception('PDF export not yet implemented. Please use CSV export.');
    }

    /**
     * Get staff attendance summary
     */
    private function getStaffAttendanceSummary(int $schoolId, string $date): array
    {
        $totalStaff = User::where('school_id', $schoolId)
                         ->where('role', 'IN', ['teacher', 'admin'])
                         ->where('is_active', true)
                         ->count();
        
        $attendanceRecords = StaffAttendance::where('school_id', $schoolId)
                                          ->where('attendance_date', $date)
                                          ->get();
        
        $summary = [
            'total_staff' => $totalStaff,
            'marked' => count($attendanceRecords),
            'not_marked' => $totalStaff - count($attendanceRecords),
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'late' => 0,
            'half_day' => 0
        ];
        
        foreach ($attendanceRecords as $record) {
            $summary[$record->status]++;
        }
        
        $summary['attendance_percentage'] = $totalStaff > 0 
            ? round(($summary['present'] / $totalStaff) * 100, 2) 
            : 0;
        
        return $summary;
    }
}