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