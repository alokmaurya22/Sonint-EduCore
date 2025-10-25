<?php

namespace App\Models;

use App\Core\Model;

/**
 * Attendance Model
 * Represents daily attendance records for students
 */
class Attendance extends Model
{
    protected $table = 'attendance';
    
    protected $fillable = [
        'attendance_type',
        'student_id',
        'teacher_id',
        'attendance_date',
        'status',
        'remarks',
        'marked_by',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get student
     */
    public function student(): ?Student
    {
        return Student::find($this->student_id);
    }

    /**
     * Get teacher who marked attendance
     */
    public function markedBy(): ?User
    {
        return User::find($this->marked_by);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Mark attendance for student
     */
    public static function markAttendance(int $studentId, string $date, string $status, int $markedBy, string $remarks = null): self
    {
        $student = Student::find($studentId);
        
        return static::updateOrCreate(
            [
                'student_id' => $studentId,
                'attendance_date' => $date
            ],
            [
                'attendance_type' => 'student',
                'status' => $status,
                'remarks' => $remarks,
                'marked_by' => $markedBy,
                'school_id' => $student->school_id
            ]
        );
    }

    /**
     * Bulk mark attendance for multiple students
     */
    public static function bulkMarkAttendance(array $attendanceData, int $markedBy): array
    {
        $results = [];
        
        foreach ($attendanceData as $data) {
            try {
                $attendance = static::markAttendance(
                    $data['student_id'],
                    $data['date'],
                    $data['status'],
                    $markedBy,
                    $data['remarks'] ?? null
                );
                
                $results[] = [
                    'success' => true,
                    'student_id' => $data['student_id'],
                    'attendance' => $attendance
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'success' => false,
                    'student_id' => $data['student_id'],
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Get attendance for date range
     */
    public static function getAttendanceForPeriod(int $studentId, string $startDate, string $endDate): array
    {
        return static::where('student_id', $studentId)
                    ->where('attendance_date', '>=', $startDate)
                    ->where('attendance_date', '<=', $endDate)
                    ->orderBy('attendance_date')
                    ->get();
    }

    /**
     * Get attendance statistics
     */
    public static function getAttendanceStats(int $studentId, string $month = null): array
    {
        $query = static::where('student_id', $studentId);
        
        if ($month) {
            $query->where('attendance_date', 'LIKE', $month . '%');
        }
        
        $records = $query->get();
        $total = count($records);
        
        if ($total === 0) {
            return [
                'total_days' => 0,
                'present' => 0,
                'absent' => 0,
                'leave' => 0,
                'late' => 0,
                'percentage' => 0
            ];
        }
        
        $stats = [
            'total_days' => $total,
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'late' => 0
        ];
        
        foreach ($records as $record) {
            $stats[$record->status]++;
        }
        
        $stats['percentage'] = round(($stats['present'] / $total) * 100, 2);
        
        return $stats;
    }

    /**
     * Get class attendance for date
     */
    public static function getClassAttendance(int $classId, string $date): array
    {
        $students = Student::byClass($classId);
        $attendance = [];
        
        foreach ($students as $student) {
            $record = static::where('student_id', $student->id)
                           ->where('attendance_date', $date)
                           ->first();
            
            $attendance[] = [
                'student' => $student,
                'status' => $record ? $record->status : 'not_marked',
                'remarks' => $record ? $record->remarks : null
            ];
        }
        
        return $attendance;
    }

    /**
     * Get daily attendance register for a class
     */
    public static function getDailyRegister(int $classId, string $date): array
    {
        $students = Student::byClass($classId);
        $register = [];
        
        foreach ($students as $student) {
            $attendance = static::where('student_id', $student->id)
                               ->where('attendance_date', $date)
                               ->first();
            
            $register[] = [
                'student' => $student,
                'status' => $attendance ? $attendance->status : 'not_marked',
                'remarks' => $attendance ? $attendance->remarks : null,
                'color_code' => static::getStatusColorCode($attendance ? $attendance->status : 'not_marked')
            ];
        }
        
        return $register;
    }

    /**
     * Get color code for attendance status
     */
    public static function getStatusColorCode(string $status): string
    {
        $colors = [
            'present' => 'success',    // Green
            'absent' => 'danger',      // Red
            'leave' => 'warning',      // Yellow
            'late' => 'info',          // Blue
            'not_marked' => 'secondary' // Gray
        ];
        
        return $colors[$status] ?? 'secondary';
    }

    /**
     * Get attendance summary for dashboard
     */
    public static function getAttendanceSummary(int $schoolId, string $date = null): array
    {
        if (!$date) {
            $date = date('Y-m-d');
        }
        
        $totalStudents = Student::where('school_id', $schoolId)
                               ->where('status', 'active')
                               ->count();
        
        $attendanceRecords = static::where('school_id', $schoolId)
                                  ->where('attendance_date', $date)
                                  ->where('attendance_type', 'student')
                                  ->get();
        
        $summary = [
            'total_students' => $totalStudents,
            'marked' => count($attendanceRecords),
            'not_marked' => $totalStudents - count($attendanceRecords),
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'late' => 0
        ];
        
        foreach ($attendanceRecords as $record) {
            $summary[$record->status]++;
        }
        
        $summary['attendance_percentage'] = $totalStudents > 0 
            ? round(($summary['present'] / $totalStudents) * 100, 2) 
            : 0;
        
        return $summary;
    }

    /**
     * Get attendance trends for analytics
     */
    public static function getAttendanceTrends(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = static::where('school_id', $schoolId)
                      ->where('attendance_date', '>=', $startDate)
                      ->where('attendance_date', '<=', $endDate)
                      ->where('attendance_type', 'student');
        
        if ($classId) {
            $query->join('students', 'attendance.student_id', '=', 'students.id')
                  ->where('students.class_id', $classId);
        }
        
        $records = $query->select('attendance_date', 'status')
                        ->get();
        
        $trends = [];
        $dates = [];
        
        // Generate date range
        $current = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        
        while ($current <= $end) {
            $dateStr = $current->format('Y-m-d');
            $dates[] = $dateStr;
            $trends[$dateStr] = [
                'date' => $dateStr,
                'present' => 0,
                'absent' => 0,
                'leave' => 0,
                'late' => 0,
                'total' => 0
            ];
            $current->add(new \DateInterval('P1D'));
        }
        
        // Fill in actual data
        foreach ($records as $record) {
            if (isset($trends[$record->attendance_date])) {
                $trends[$record->attendance_date][$record->status]++;
                $trends[$record->attendance_date]['total']++;
            }
        }
        
        // Calculate percentages
        foreach ($trends as &$trend) {
            if ($trend['total'] > 0) {
                $trend['percentage'] = round(($trend['present'] / $trend['total']) * 100, 2);
            } else {
                $trend['percentage'] = 0;
            }
        }
        
        return array_values($trends);
    }

    /**
     * Get status distribution for analytics
     */
    public static function getStatusDistribution(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = static::where('school_id', $schoolId)
                      ->where('attendance_date', '>=', $startDate)
                      ->where('attendance_date', '<=', $endDate)
                      ->where('attendance_type', 'student');
        
        if ($classId) {
            $query->join('students', 'attendance.student_id', '=', 'students.id')
                  ->where('students.class_id', $classId);
        }
        
        $records = $query->select('status')->get();
        
        $distribution = [
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'late' => 0
        ];
        
        foreach ($records as $record) {
            $distribution[$record->status]++;
        }
        
        $total = array_sum($distribution);
        
        // Calculate percentages
        foreach ($distribution as $status => &$count) {
            $percentage = $total > 0 ? round(($count / $total) * 100, 2) : 0;
            $count = [
                'count' => $count,
                'percentage' => $percentage
            ];
        }
        
        return $distribution;
    }

    /**
     * Get class-wise attendance summary
     */
    public static function getClassWiseSummary(int $schoolId, string $startDate, string $endDate): array
    {
        $query = static::join('students', 'attendance.student_id', '=', 'students.id')
                      ->join('school_classes', 'students.class_id', '=', 'school_classes.id')
                      ->where('attendance.school_id', $schoolId)
                      ->where('attendance.attendance_date', '>=', $startDate)
                      ->where('attendance.attendance_date', '<=', $endDate)
                      ->where('attendance.attendance_type', 'student')
                      ->select('school_classes.id', 'school_classes.name', 'attendance.status')
                      ->get();
        
        $summary = [];
        
        foreach ($query as $record) {
            $classId = $record->id;
            $className = $record->name;
            
            if (!isset($summary[$classId])) {
                $summary[$classId] = [
                    'class_id' => $classId,
                    'class_name' => $className,
                    'present' => 0,
                    'absent' => 0,
                    'leave' => 0,
                    'late' => 0,
                    'total' => 0
                ];
            }
            
            $summary[$classId][$record->status]++;
            $summary[$classId]['total']++;
        }
        
        // Calculate percentages
        foreach ($summary as &$class) {
            if ($class['total'] > 0) {
                $class['percentage'] = round(($class['present'] / $class['total']) * 100, 2);
            } else {
                $class['percentage'] = 0;
            }
        }
        
        return array_values($summary);
    }

    /**
     * Get report data for export
     */
    public static function getReportData(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = static::join('students', 'attendance.student_id', '=', 'students.id')
                      ->join('school_classes', 'students.class_id', '=', 'school_classes.id')
                      ->join('users', 'attendance.marked_by', '=', 'users.id')
                      ->where('attendance.school_id', $schoolId)
                      ->where('attendance.attendance_date', '>=', $startDate)
                      ->where('attendance.attendance_date', '<=', $endDate)
                      ->where('attendance.attendance_type', 'student');
        
        if ($classId) {
            $query->where('students.class_id', $classId);
        }
        
        return $query->select(
                        'attendance.attendance_date',
                        'students.admission_number',
                        'students.first_name',
                        'students.last_name',
                        'school_classes.name as class_name',
                        'attendance.status',
                        'attendance.remarks',
                        'users.username as marked_by_name'
                      )
                      ->selectRaw("CONCAT(students.first_name, ' ', students.last_name) as student_name")
                      ->orderBy('attendance.attendance_date')
                      ->orderBy('school_classes.name')
                      ->orderBy('students.first_name')
                      ->get();
    }

    /**
     * Get monthly attendance data
     */
    public static function getMonthlyAttendanceData(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = static::where('school_id', $schoolId)
                      ->where('attendance_date', '>=', $startDate)
                      ->where('attendance_date', '<=', $endDate)
                      ->where('attendance_type', 'student');
        
        if ($classId) {
            $query->join('students', 'attendance.student_id', '=', 'students.id')
                  ->where('students.class_id', $classId);
        }
        
        return $query->select('attendance.*')->get();
    }

    /**
     * Get student attendance summary
     */
    public static function getStudentAttendanceSummary(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = static::join('students', 'attendance.student_id', '=', 'students.id')
                      ->join('school_classes', 'students.class_id', '=', 'school_classes.id')
                      ->where('attendance.school_id', $schoolId)
                      ->where('attendance.attendance_date', '>=', $startDate)
                      ->where('attendance.attendance_date', '<=', $endDate)
                      ->where('attendance.attendance_type', 'student');
        
        if ($classId) {
            $query->where('students.class_id', $classId);
        }
        
        $records = $query->select(
                        'students.id as student_id',
                        'students.admission_number',
                        'students.first_name',
                        'students.last_name',
                        'school_classes.name as class_name',
                        'attendance.status'
                      )
                      ->selectRaw("CONCAT(students.first_name, ' ', students.last_name) as student_name")
                      ->get();
        
        // Group by student and calculate stats
        $summary = [];
        foreach ($records as $record) {
            $studentId = $record->student_id;
            
            if (!isset($summary[$studentId])) {
                $summary[$studentId] = [
                    'student_id' => $studentId,
                    'admission_number' => $record->admission_number,
                    'student_name' => $record->student_name,
                    'class_name' => $record->class_name,
                    'total_days' => 0,
                    'present' => 0,
                    'absent' => 0,
                    'leave' => 0,
                    'late' => 0
                ];
            }
            
            $summary[$studentId]['total_days']++;
            $summary[$studentId][$record->status]++;
        }
        
        // Calculate percentages
        foreach ($summary as &$student) {
            if ($student['total_days'] > 0) {
                $student['attendance_percentage'] = round(($student['present'] / $student['total_days']) * 100, 2);
            } else {
                $student['attendance_percentage'] = 0;
            }
        }
        
        return array_values($summary);
    }

    /**
     * Get attendance by day of week
     */
    public static function getAttendanceByDayOfWeek(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = static::where('school_id', $schoolId)
                      ->where('attendance_date', '>=', $startDate)
                      ->where('attendance_date', '<=', $endDate)
                      ->where('attendance_type', 'student');
        
        if ($classId) {
            $query->join('students', 'attendance.student_id', '=', 'students.id')
                  ->where('students.class_id', $classId);
        }
        
        $records = $query->select('attendance_date', 'status')->get();
        
        $dayStats = [
            'Monday' => ['present' => 0, 'absent' => 0, 'leave' => 0, 'late' => 0, 'total' => 0],
            'Tuesday' => ['present' => 0, 'absent' => 0, 'leave' => 0, 'late' => 0, 'total' => 0],
            'Wednesday' => ['present' => 0, 'absent' => 0, 'leave' => 0, 'late' => 0, 'total' => 0],
            'Thursday' => ['present' => 0, 'absent' => 0, 'leave' => 0, 'late' => 0, 'total' => 0],
            'Friday' => ['present' => 0, 'absent' => 0, 'leave' => 0, 'late' => 0, 'total' => 0],
            'Saturday' => ['present' => 0, 'absent' => 0, 'leave' => 0, 'late' => 0, 'total' => 0]
        ];
        
        foreach ($records as $record) {
            $dayName = date('l', strtotime($record->attendance_date));
            if (isset($dayStats[$dayName])) {
                $dayStats[$dayName][$record->status]++;
                $dayStats[$dayName]['total']++;
            }
        }
        
        // Calculate percentages
        foreach ($dayStats as $day => &$stats) {
            if ($stats['total'] > 0) {
                $stats['percentage'] = round(($stats['present'] / $stats['total']) * 100, 2);
            } else {
                $stats['percentage'] = 0;
            }
        }
        
        return $dayStats;
    }

    /**
     * Get monthly comparison
     */
    public static function getMonthlyComparison(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = static::where('school_id', $schoolId)
                      ->where('attendance_date', '>=', $startDate)
                      ->where('attendance_date', '<=', $endDate)
                      ->where('attendance_type', 'student');
        
        if ($classId) {
            $query->join('students', 'attendance.student_id', '=', 'students.id')
                  ->where('students.class_id', $classId);
        }
        
        $records = $query->select('attendance_date', 'status')->get();
        
        $monthlyStats = [];
        
        foreach ($records as $record) {
            $month = date('Y-m', strtotime($record->attendance_date));
            
            if (!isset($monthlyStats[$month])) {
                $monthlyStats[$month] = [
                    'month' => $month,
                    'present' => 0,
                    'absent' => 0,
                    'leave' => 0,
                    'late' => 0,
                    'total' => 0
                ];
            }
            
            $monthlyStats[$month][$record->status]++;
            $monthlyStats[$month]['total']++;
        }
        
        // Calculate percentages
        foreach ($monthlyStats as &$stats) {
            if ($stats['total'] > 0) {
                $stats['percentage'] = round(($stats['present'] / $stats['total']) * 100, 2);
            } else {
                $stats['percentage'] = 0;
            }
        }
        
        return array_values($monthlyStats);
    }

    /**
     * Get student performance ranking
     */
    public static function getStudentPerformanceRanking(int $schoolId, string $startDate, string $endDate, ?int $classId = null, int $limit = 10): array
    {
        $summaryData = static::getStudentAttendanceSummary($schoolId, $startDate, $endDate, $classId);
        
        // Sort by attendance percentage
        usort($summaryData, function($a, $b) {
            return $b['attendance_percentage'] <=> $a['attendance_percentage'];
        });
        
        return array_slice($summaryData, 0, $limit);
    }

    /**
     * Get low attendance students
     */
    public static function getLowAttendanceStudents(int $schoolId, string $startDate, string $endDate, ?int $classId = null, float $threshold = 75): array
    {
        $summaryData = static::getStudentAttendanceSummary($schoolId, $startDate, $endDate, $classId);
        
        return array_filter($summaryData, function($student) use ($threshold) {
            return $student['attendance_percentage'] < $threshold && $student['total_days'] > 0;
        });
    }

    /**
     * Get perfect attendance students
     */
    public static function getPerfectAttendanceStudents(int $schoolId, string $startDate, string $endDate, ?int $classId = null): array
    {
        $summaryData = static::getStudentAttendanceSummary($schoolId, $startDate, $endDate, $classId);
        
        return array_filter($summaryData, function($student) {
            return $student['attendance_percentage'] == 100 && $student['total_days'] > 0;
        });
    }

    /**
     * Get class attendance stats
     */
    public static function getClassAttendanceStats(int $schoolId, string $startDate, string $endDate, int $classId): array
    {
        $records = static::join('students', 'attendance.student_id', '=', 'students.id')
                        ->where('attendance.school_id', $schoolId)
                        ->where('attendance.attendance_date', '>=', $startDate)
                        ->where('attendance.attendance_date', '<=', $endDate)
                        ->where('attendance.attendance_type', 'student')
                        ->where('students.class_id', $classId)
                        ->select('attendance.status')
                        ->get();
        
        $stats = [
            'total_records' => count($records),
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'late' => 0,
            'attendance_percentage' => 0
        ];
        
        foreach ($records as $record) {
            $stats[$record->status]++;
        }
        
        if ($stats['total_records'] > 0) {
            $stats['attendance_percentage'] = round(($stats['present'] / $stats['total_records']) * 100, 2);
        }
        
        return $stats;
    }

    /**
     * Validate attendance data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'attendance_type' => 'required|in:student,staff',
            'student_id' => 'required_if:attendance_type,student|integer|exists:students,id',
            'attendance_date' => 'required|date',
            'status' => 'required|in:present,absent,leave,late',
            'marked_by' => 'required|integer|exists:users,id',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}