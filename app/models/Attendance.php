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
                'status' => $status,
                'remarks' => $remarks,
                'marked_by' => $markedBy,
                'school_id' => $student->school_id
            ]
        );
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
     * Validate attendance data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'student_id' => 'required|integer|exists:students,id',
            'attendance_date' => 'required|date',
            'status' => 'required|in:present,absent,leave,late',
            'marked_by' => 'required|integer|exists:users,id',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}