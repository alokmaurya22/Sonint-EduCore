<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\Transaction;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\SchoolClass;

/**
 * Analytics Service
 * Provides data analytics and chart data for dashboard visualizations
 */
class AnalyticsService
{
    /**
     * Get attendance trends data for charts
     */
    public function getAttendanceTrends(int $schoolId, int $days = 30): array
    {
        $data = [];
        $labels = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('M j', strtotime($date));

            $present = Attendance::where('school_id', $schoolId)
                                ->where('attendance_date', $date)
                                ->where('status', 'present')
                                ->count();

            $absent = Attendance::where('school_id', $schoolId)
                               ->where('attendance_date', $date)
                               ->where('status', 'absent')
                               ->count();

            $late = Attendance::where('school_id', $schoolId)
                             ->where('attendance_date', $date)
                             ->where('status', 'late')
                             ->count();

            $data['present'][] = $present;
            $data['absent'][] = $absent;
            $data['late'][] = $late;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Present',
                    'data' => $data['present'],
                    'backgroundColor' => 'rgba(40, 167, 69, 0.8)',
                    'borderColor' => 'rgba(40, 167, 69, 1)',
                    'borderWidth' => 2,
                    'fill' => false
                ],
                [
                    'label' => 'Absent',
                    'data' => $data['absent'],
                    'backgroundColor' => 'rgba(220, 53, 69, 0.8)',
                    'borderColor' => 'rgba(220, 53, 69, 1)',
                    'borderWidth' => 2,
                    'fill' => false
                ],
                [
                    'label' => 'Late',
                    'data' => $data['late'],
                    'backgroundColor' => 'rgba(255, 193, 7, 0.8)',
                    'borderColor' => 'rgba(255, 193, 7, 1)',
                    'borderWidth' => 2,
                    'fill' => false
                ]
            ]
        ];
    }

    /**
     * Get fee collection trends data for charts
     */
    public function getFeeCollectionTrends(int $schoolId, int $months = 12): array
    {
        $data = [];
        $labels = [];
        $collectedData = [];
        $pendingData = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} months"));
            $labels[] = date('M Y', strtotime($month . '-01'));

            // Collected amount for the month
            $collected = Transaction::where('school_id', $schoolId)
                                  ->where('payment_status', 'success')
                                  ->where('created_at', 'like', $month . '%')
                                  ->sum('amount');

            // Pending amount at end of month
            $pending = Fee::where('school_id', $schoolId)
                         ->where('status', 'pending')
                         ->where('due_date', 'like', $month . '%')
                         ->sum('amount');

            $collectedData[] = floatval($collected);
            $pendingData[] = floatval($pending);
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Collected (₹)',
                    'data' => $collectedData,
                    'backgroundColor' => 'rgba(40, 167, 69, 0.8)',
                    'borderColor' => 'rgba(40, 167, 69, 1)',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.4
                ],
                [
                    'label' => 'Pending (₹)',
                    'data' => $pendingData,
                    'backgroundColor' => 'rgba(255, 193, 7, 0.3)',
                    'borderColor' => 'rgba(255, 193, 7, 1)',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.4
                ]
            ]
        ];
    }

    /**
     * Get student strength analytics by class and gender
     */
    public function getStudentStrengthAnalytics(int $schoolId): array
    {
        // By Gender
        $maleCount = Student::where('school_id', $schoolId)
                           ->where('status', 'active')
                           ->where('gender', 'male')
                           ->count();

        $femaleCount = Student::where('school_id', $schoolId)
                             ->where('status', 'active')
                             ->where('gender', 'female')
                             ->count();

        $genderData = [
            'labels' => ['Male', 'Female'],
            'datasets' => [
                [
                    'data' => [$maleCount, $femaleCount],
                    'backgroundColor' => [
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(255, 99, 132, 0.8)'
                    ],
                    'borderColor' => [
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 99, 132, 1)'
                    ],
                    'borderWidth' => 1
                ]
            ]
        ];

        // By Class
        $classCounts = Student::selectRaw('class_id, COUNT(*) as count')
                             ->where('school_id', $schoolId)
                             ->where('status', 'active')
                             ->groupBy('class_id')
                             ->get();

        $classLabels = [];
        $classData = [];

        foreach ($classCounts as $classCount) {
            // Get class name (simplified - would need proper class relationship)
            $classLabels[] = 'Class ' . ($classCount['class_id'] ?? 'Unknown');
            $classData[] = $classCount['count'];
        }

        $classStrengthData = [
            'labels' => $classLabels,
            'datasets' => [
                [
                    'label' => 'Students',
                    'data' => $classData,
                    'backgroundColor' => 'rgba(0, 74, 173, 0.8)',
                    'borderColor' => 'rgba(0, 74, 173, 1)',
                    'borderWidth' => 1
                ]
            ]
        ];

        return [
            'gender' => $genderData,
            'class_strength' => $classStrengthData
        ];
    }

    /**
     * Get exam performance analytics by subject and class
     */
    public function getExamPerformanceAnalytics(int $schoolId, int $examId = null): array
    {
        $query = ExamResult::where('school_id', $schoolId);
        
        if ($examId) {
            $query->where('exam_id', $examId);
        }

        $results = $query->get();

        // Group by subject
        $subjectPerformance = [];
        $classPerformance = [];

        foreach ($results as $result) {
            $subject = $result['subject'] ?? 'Unknown';
            $classId = $result['class_id'] ?? 0;
            $marks = floatval($result['marks_obtained'] ?? 0);
            $totalMarks = floatval($result['total_marks'] ?? 100);
            $percentage = $totalMarks > 0 ? ($marks / $totalMarks) * 100 : 0;

            // Subject performance
            if (!isset($subjectPerformance[$subject])) {
                $subjectPerformance[$subject] = [
                    'total_percentage' => 0,
                    'count' => 0
                ];
            }
            $subjectPerformance[$subject]['total_percentage'] += $percentage;
            $subjectPerformance[$subject]['count']++;

            // Class performance
            $className = 'Class ' . $classId;
            if (!isset($classPerformance[$className])) {
                $classPerformance[$className] = [
                    'total_percentage' => 0,
                    'count' => 0
                ];
            }
            $classPerformance[$className]['total_percentage'] += $percentage;
            $classPerformance[$className]['count']++;
        }

        // Calculate averages
        $subjectLabels = [];
        $subjectData = [];
        foreach ($subjectPerformance as $subject => $data) {
            $subjectLabels[] = $subject;
            $subjectData[] = $data['count'] > 0 ? round($data['total_percentage'] / $data['count'], 2) : 0;
        }

        $classLabels = [];
        $classData = [];
        foreach ($classPerformance as $class => $data) {
            $classLabels[] = $class;
            $classData[] = $data['count'] > 0 ? round($data['total_percentage'] / $data['count'], 2) : 0;
        }

        return [
            'subject_performance' => [
                'labels' => $subjectLabels,
                'datasets' => [
                    [
                        'label' => 'Average Percentage',
                        'data' => $subjectData,
                        'backgroundColor' => 'rgba(153, 102, 255, 0.8)',
                        'borderColor' => 'rgba(153, 102, 255, 1)',
                        'borderWidth' => 1
                    ]
                ]
            ],
            'class_performance' => [
                'labels' => $classLabels,
                'datasets' => [
                    [
                        'label' => 'Average Percentage',
                        'data' => $classData,
                        'backgroundColor' => 'rgba(255, 159, 64, 0.8)',
                        'borderColor' => 'rgba(255, 159, 64, 1)',
                        'borderWidth' => 1
                    ]
                ]
            ]
        ];
    }

    /**
     * Get monthly attendance percentage for a specific student
     */
    public function getStudentAttendanceAnalytics(int $studentId, int $months = 6): array
    {
        $data = [];
        $labels = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} months"));
            $labels[] = date('M Y', strtotime($month . '-01'));

            $monthStart = $month . '-01';
            $monthEnd = date('Y-m-t', strtotime($monthStart));

            $totalDays = Attendance::where('student_id', $studentId)
                                 ->whereBetween('attendance_date', [$monthStart, $monthEnd])
                                 ->count();

            $presentDays = Attendance::where('student_id', $studentId)
                                   ->whereBetween('attendance_date', [$monthStart, $monthEnd])
                                   ->where('status', 'present')
                                   ->count();

            $percentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0;
            $data[] = $percentage;
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Attendance %',
                    'data' => $data,
                    'backgroundColor' => 'rgba(0, 74, 173, 0.2)',
                    'borderColor' => 'rgba(0, 74, 173, 1)',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.4
                ]
            ]
        ];
    }

    /**
     * Get fee payment analytics for a specific student
     */
    public function getStudentFeeAnalytics(int $studentId, int $months = 12): array
    {
        $data = [];
        $labels = [];
        $paidData = [];
        $pendingData = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} months"));
            $labels[] = date('M Y', strtotime($month . '-01'));

            // Paid amount for the month
            $paid = Transaction::join('fees', 'transactions.fee_id', '=', 'fees.id')
                              ->where('fees.student_id', $studentId)
                              ->where('transactions.payment_status', 'success')
                              ->where('transactions.created_at', 'like', $month . '%')
                              ->sum('transactions.amount');

            // Pending amount for the month
            $pending = Fee::where('student_id', $studentId)
                         ->where('status', 'pending')
                         ->where('due_date', 'like', $month . '%')
                         ->sum('amount');

            $paidData[] = floatval($paid);
            $pendingData[] = floatval($pending);
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Paid (₹)',
                    'data' => $paidData,
                    'backgroundColor' => 'rgba(40, 167, 69, 0.8)',
                    'borderColor' => 'rgba(40, 167, 69, 1)',
                    'borderWidth' => 2
                ],
                [
                    'label' => 'Pending (₹)',
                    'data' => $pendingData,
                    'backgroundColor' => 'rgba(255, 193, 7, 0.8)',
                    'borderColor' => 'rgba(255, 193, 7, 1)',
                    'borderWidth' => 2
                ]
            ]
        ];
    }

    /**
     * Get comprehensive dashboard analytics
     */
    public function getDashboardAnalytics(int $schoolId): array
    {
        return [
            'attendance_trends' => $this->getAttendanceTrends($schoolId),
            'fee_collection_trends' => $this->getFeeCollectionTrends($schoolId),
            'student_strength' => $this->getStudentStrengthAnalytics($schoolId),
            'exam_performance' => $this->getExamPerformanceAnalytics($schoolId)
        ];
    }

    /**
     * Get real-time dashboard statistics
     */
    public function getRealTimeStats(int $schoolId): array
    {
        $today = date('Y-m-d');
        $thisMonth = date('Y-m');

        return [
            'today_attendance' => [
                'present' => Attendance::where('school_id', $schoolId)
                                      ->where('attendance_date', $today)
                                      ->where('status', 'present')
                                      ->count(),
                'absent' => Attendance::where('school_id', $schoolId)
                                     ->where('attendance_date', $today)
                                     ->where('status', 'absent')
                                     ->count(),
                'total_students' => Student::where('school_id', $schoolId)
                                          ->where('status', 'active')
                                          ->count()
            ],
            'this_month_collection' => Transaction::where('school_id', $schoolId)
                                                ->where('payment_status', 'success')
                                                ->where('created_at', 'like', $thisMonth . '%')
                                                ->sum('amount'),
            'pending_fees' => Fee::where('school_id', $schoolId)
                                ->where('status', 'pending')
                                ->sum('amount'),
            'upcoming_exams' => Exam::where('school_id', $schoolId)
                                  ->where('exam_date', '>=', $today)
                                  ->where('exam_date', '<=', date('Y-m-d', strtotime('+30 days')))
                                  ->count()
        ];
    }
}