<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\Transaction;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Homework;
use App\Models\Notice;

/**
 * Report Service
 * Handles report generation and export functionality
 */
class ReportService
{
    /**
     * Generate attendance report
     */
    public function generateAttendanceReport(int $schoolId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? date('Y-m-01');
        $endDate = $filters['end_date'] ?? date('Y-m-t');
        $classId = $filters['class_id'] ?? null;
        $studentId = $filters['student_id'] ?? null;

        $query = Attendance::where('school_id', $schoolId)
                          ->whereBetween('attendance_date', [$startDate, $endDate]);

        if ($classId) {
            $query->whereHas('student', function($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }

        if ($studentId) {
            $query->where('student_id', $studentId);
        }

        $attendanceRecords = $query->orderBy('attendance_date', 'desc')->get();

        // Calculate statistics
        $totalRecords = count($attendanceRecords);
        $presentCount = 0;
        $absentCount = 0;
        $lateCount = 0;

        foreach ($attendanceRecords as $record) {
            switch ($record['status']) {
                case 'present':
                    $presentCount++;
                    break;
                case 'absent':
                    $absentCount++;
                    break;
                case 'late':
                    $lateCount++;
                    break;
            }
        }

        return [
            'title' => 'Attendance Report',
            'period' => $startDate . ' to ' . $endDate,
            'summary' => [
                'total_records' => $totalRecords,
                'present_count' => $presentCount,
                'absent_count' => $absentCount,
                'late_count' => $lateCount,
                'attendance_percentage' => $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 2) : 0
            ],
            'records' => $attendanceRecords,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate fee collection report
     */
    public function generateFeeCollectionReport(int $schoolId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? date('Y-m-01');
        $endDate = $filters['end_date'] ?? date('Y-m-t');
        $feeType = $filters['fee_type'] ?? null;
        $status = $filters['status'] ?? null;

        $query = Fee::where('school_id', $schoolId)
                   ->whereBetween('created_at', [$startDate, $endDate]);

        if ($feeType) {
            $query->where('fee_type', $feeType);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $feeRecords = $query->orderBy('created_at', 'desc')->get();

        // Calculate statistics
        $totalAmount = 0;
        $collectedAmount = 0;
        $pendingAmount = 0;
        $overdueAmount = 0;

        foreach ($feeRecords as $record) {
            $totalAmount += $record['amount'];
            
            switch ($record['status']) {
                case 'paid':
                    $collectedAmount += $record['amount'];
                    break;
                case 'pending':
                    $pendingAmount += $record['amount'];
                    if (strtotime($record['due_date']) < time()) {
                        $overdueAmount += $record['amount'];
                    }
                    break;
            }
        }

        // Get payment transactions
        $transactions = Transaction::where('school_id', $schoolId)
                                 ->where('payment_status', 'success')
                                 ->whereBetween('created_at', [$startDate, $endDate])
                                 ->orderBy('created_at', 'desc')
                                 ->get();

        return [
            'title' => 'Fee Collection Report',
            'period' => $startDate . ' to ' . $endDate,
            'summary' => [
                'total_amount' => $totalAmount,
                'collected_amount' => $collectedAmount,
                'pending_amount' => $pendingAmount,
                'overdue_amount' => $overdueAmount,
                'collection_percentage' => $totalAmount > 0 ? round(($collectedAmount / $totalAmount) * 100, 2) : 0
            ],
            'fee_records' => $feeRecords,
            'transactions' => $transactions,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate exam performance report
     */
    public function generateExamPerformanceReport(int $schoolId, array $filters = []): array
    {
        $examId = $filters['exam_id'] ?? null;
        $classId = $filters['class_id'] ?? null;
        $subject = $filters['subject'] ?? null;

        $query = ExamResult::where('school_id', $schoolId);

        if ($examId) {
            $query->where('exam_id', $examId);
        }

        if ($classId) {
            $query->where('class_id', $classId);
        }

        if ($subject) {
            $query->where('subject', $subject);
        }

        $examResults = $query->orderBy('created_at', 'desc')->get();

        // Calculate statistics
        $totalStudents = count($examResults);
        $totalMarks = 0;
        $totalObtained = 0;
        $passCount = 0;
        $failCount = 0;
        $gradeDistribution = ['A+' => 0, 'A' => 0, 'B+' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

        foreach ($examResults as $result) {
            $totalMarks += $result['total_marks'];
            $totalObtained += $result['marks_obtained'];
            
            $percentage = ($result['marks_obtained'] / $result['total_marks']) * 100;
            
            if ($percentage >= 40) {
                $passCount++;
            } else {
                $failCount++;
            }

            // Grade calculation
            if ($percentage >= 90) $gradeDistribution['A+']++;
            elseif ($percentage >= 80) $gradeDistribution['A']++;
            elseif ($percentage >= 70) $gradeDistribution['B+']++;
            elseif ($percentage >= 60) $gradeDistribution['B']++;
            elseif ($percentage >= 50) $gradeDistribution['C']++;
            elseif ($percentage >= 40) $gradeDistribution['D']++;
            else $gradeDistribution['F']++;
        }

        return [
            'title' => 'Exam Performance Report',
            'filters' => $filters,
            'summary' => [
                'total_students' => $totalStudents,
                'average_percentage' => $totalMarks > 0 ? round(($totalObtained / $totalMarks) * 100, 2) : 0,
                'pass_count' => $passCount,
                'fail_count' => $failCount,
                'pass_percentage' => $totalStudents > 0 ? round(($passCount / $totalStudents) * 100, 2) : 0,
                'grade_distribution' => $gradeDistribution
            ],
            'results' => $examResults,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate student profile report
     */
    public function generateStudentProfileReport(int $schoolId, array $filters = []): array
    {
        $classId = $filters['class_id'] ?? null;
        $status = $filters['status'] ?? 'active';

        $query = Student::where('school_id', $schoolId);

        if ($classId) {
            $query->where('class_id', $classId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $students = $query->orderBy('first_name')->get();

        // Calculate statistics
        $totalStudents = count($students);
        $genderDistribution = ['male' => 0, 'female' => 0, 'other' => 0];
        $classDistribution = [];

        foreach ($students as $student) {
            $genderDistribution[$student['gender']]++;
            
            $className = 'Class ' . ($student['class_id'] ?? 'Unknown');
            if (!isset($classDistribution[$className])) {
                $classDistribution[$className] = 0;
            }
            $classDistribution[$className]++;
        }

        return [
            'title' => 'Student Profile Report',
            'filters' => $filters,
            'summary' => [
                'total_students' => $totalStudents,
                'gender_distribution' => $genderDistribution,
                'class_distribution' => $classDistribution
            ],
            'students' => $students,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Generate library report
     */
    public function generateLibraryReport(int $schoolId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? date('Y-m-01');
        $endDate = $filters['end_date'] ?? date('Y-m-t');

        // Get book issues
        $bookIssues = BookIssue::where('school_id', $schoolId)
                              ->whereBetween('issue_date', [$startDate, $endDate])
                              ->orderBy('issue_date', 'desc')
                              ->get();

        // Get total books
        $totalBooks = Book::where('school_id', $schoolId)->count();
        $issuedBooks = BookIssue::where('school_id', $schoolId)
                               ->whereNull('return_date')
                               ->count();
        $overdueBooks = BookIssue::where('school_id', $schoolId)
                                ->whereNull('return_date')
                                ->where('due_date', '<', date('Y-m-d'))
                                ->count();

        return [
            'title' => 'Library Report',
            'period' => $startDate . ' to ' . $endDate,
            'summary' => [
                'total_books' => $totalBooks,
                'issued_books' => $issuedBooks,
                'available_books' => $totalBooks - $issuedBooks,
                'overdue_books' => $overdueBooks,
                'total_issues' => count($bookIssues)
            ],
            'book_issues' => $bookIssues,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Export report to PDF
     */
    public function exportToPdf(array $reportData, string $filename = null): string
    {
        $filename = $filename ?? 'report_' . date('Y-m-d_H-i-s') . '.pdf';
        
        // Simple HTML to PDF conversion (would use a proper PDF library in production)
        $html = $this->generateReportHtml($reportData);
        
        // For now, return HTML content (in production, use TCPDF or similar)
        return $html;
    }

    /**
     * Export report to CSV
     */
    public function exportToCsv(array $reportData, string $filename = null): void
    {
        $filename = $filename ?? 'report_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Write report header
        fputcsv($output, [$reportData['title']]);
        fputcsv($output, ['Generated: ' . $reportData['generated_at']]);
        fputcsv($output, []); // Empty row
        
        // Write summary if available
        if (isset($reportData['summary'])) {
            fputcsv($output, ['SUMMARY']);
            foreach ($reportData['summary'] as $key => $value) {
                if (is_array($value)) {
                    fputcsv($output, [ucfirst(str_replace('_', ' ', $key))]);
                    foreach ($value as $subKey => $subValue) {
                        fputcsv($output, ['  ' . ucfirst(str_replace('_', ' ', $subKey)), $subValue]);
                    }
                } else {
                    fputcsv($output, [ucfirst(str_replace('_', ' ', $key)), $value]);
                }
            }
            fputcsv($output, []); // Empty row
        }
        
        // Write detailed data based on report type
        $this->writeCsvData($output, $reportData);
        
        fclose($output);
        exit;
    }

    /**
     * Write CSV data based on report type
     */
    private function writeCsvData($output, array $reportData): void
    {
        if (isset($reportData['records'])) {
            // Attendance report
            fputcsv($output, ['ATTENDANCE RECORDS']);
            fputcsv($output, ['Date', 'Student ID', 'Student Name', 'Status', 'Remarks']);
            
            foreach ($reportData['records'] as $record) {
                fputcsv($output, [
                    $record['attendance_date'],
                    $record['student_id'],
                    $record['student_name'] ?? 'N/A',
                    ucfirst($record['status']),
                    $record['remarks'] ?? ''
                ]);
            }
        } elseif (isset($reportData['fee_records'])) {
            // Fee collection report
            fputcsv($output, ['FEE RECORDS']);
            fputcsv($output, ['Student ID', 'Fee Type', 'Amount', 'Due Date', 'Status']);
            
            foreach ($reportData['fee_records'] as $record) {
                fputcsv($output, [
                    $record['student_id'],
                    ucfirst($record['fee_type']),
                    $record['amount'],
                    $record['due_date'],
                    ucfirst($record['status'])
                ]);
            }
        } elseif (isset($reportData['results'])) {
            // Exam performance report
            fputcsv($output, ['EXAM RESULTS']);
            fputcsv($output, ['Student ID', 'Subject', 'Marks Obtained', 'Total Marks', 'Percentage', 'Grade']);
            
            foreach ($reportData['results'] as $result) {
                $percentage = ($result['marks_obtained'] / $result['total_marks']) * 100;
                $grade = $this->calculateGrade($percentage);
                
                fputcsv($output, [
                    $result['student_id'],
                    $result['subject'],
                    $result['marks_obtained'],
                    $result['total_marks'],
                    round($percentage, 2) . '%',
                    $grade
                ]);
            }
        } elseif (isset($reportData['students'])) {
            // Student profile report
            fputcsv($output, ['STUDENT PROFILES']);
            fputcsv($output, ['Admission No', 'Name', 'Gender', 'Class', 'Status', 'Admission Date']);
            
            foreach ($reportData['students'] as $student) {
                fputcsv($output, [
                    $student['admission_number'],
                    $student['first_name'] . ' ' . $student['last_name'],
                    ucfirst($student['gender']),
                    'Class ' . ($student['class_id'] ?? 'N/A'),
                    ucfirst($student['status']),
                    $student['admission_date']
                ]);
            }
        }
    }

    /**
     * Generate HTML for PDF export
     */
    private function generateReportHtml(array $reportData): string
    {
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>' . $reportData['title'] . '</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .summary { background: #f8f9fa; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #004aad; color: white; }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . $reportData['title'] . '</h1>
                <p>Generated on: ' . $reportData['generated_at'] . '</p>';
        
        if (isset($reportData['period'])) {
            $html .= '<p>Period: ' . $reportData['period'] . '</p>';
        }
        
        $html .= '</div>';
        
        // Add summary section
        if (isset($reportData['summary'])) {
            $html .= '<div class="summary">
                <h3>Summary</h3>';
            
            foreach ($reportData['summary'] as $key => $value) {
                if (is_array($value)) {
                    $html .= '<h4>' . ucfirst(str_replace('_', ' ', $key)) . '</h4>';
                    foreach ($value as $subKey => $subValue) {
                        $html .= '<p><strong>' . ucfirst(str_replace('_', ' ', $subKey)) . ':</strong> ' . $subValue . '</p>';
                    }
                } else {
                    $html .= '<p><strong>' . ucfirst(str_replace('_', ' ', $key)) . ':</strong> ' . $value . '</p>';
                }
            }
            
            $html .= '</div>';
        }
        
        $html .= '</body></html>';
        
        return $html;
    }

    /**
     * Calculate grade based on percentage
     */
    private function calculateGrade(float $percentage): string
    {
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B+';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C';
        if ($percentage >= 40) return 'D';
        return 'F';
    }

    /**
     * Schedule report generation
     */
    public function scheduleReport(int $schoolId, string $reportType, array $filters, string $frequency, string $email): bool
    {
        // This would implement scheduled report generation
        // For now, return true as placeholder
        return true;
    }

    /**
     * Get available report types
     */
    public function getAvailableReportTypes(): array
    {
        return [
            'attendance' => 'Attendance Report',
            'fee_collection' => 'Fee Collection Report',
            'exam_performance' => 'Exam Performance Report',
            'student_profile' => 'Student Profile Report',
            'library' => 'Library Report'
        ];
    }
}