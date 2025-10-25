<?php

namespace App\Models;

use App\Core\Model;

/**
 * Staff Attendance Model
 * Represents daily attendance records for staff members
 */
class StaffAttendance extends Model
{
    protected $table = 'staff_attendance';
    
    protected $fillable = [
        'staff_id',
        'attendance_date',
        'status',
        'check_in_time',
        'check_out_time',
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
     * Get staff member
     */
    public function staff(): ?User
    {
        return User::find($this->staff_id);
    }

    /**
     * Get user who marked attendance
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
     * Mark attendance for staff
     */
    public static function markAttendance(
        int $staffId, 
        string $date, 
        string $status, 
        int $markedBy, 
        string $checkInTime = null,
        string $checkOutTime = null,
        string $remarks = null
    ): self {
        $staff = User::find($staffId);
        
        return static::updateOrCreate(
            [
                'staff_id' => $staffId,
                'attendance_date' => $date
            ],
            [
                'status' => $status,
                'check_in_time' => $checkInTime,
                'check_out_time' => $checkOutTime,
                'remarks' => $remarks,
                'marked_by' => $markedBy,
                'school_id' => $staff->school_id
            ]
        );
    }

    /**
     * Get attendance for date range
     */
    public static function getAttendanceForPeriod(int $staffId, string $startDate, string $endDate): array
    {
        return static::where('staff_id', $staffId)
                    ->where('attendance_date', '>=', $startDate)
                    ->where('attendance_date', '<=', $endDate)
                    ->orderBy('attendance_date')
                    ->get();
    }

    /**
     * Get attendance statistics
     */
    public static function getAttendanceStats(int $staffId, string $month = null): array
    {
        $query = static::where('staff_id', $staffId);
        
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
                'half_day' => 0,
                'percentage' => 0
            ];
        }
        
        $stats = [
            'total_days' => $total,
            'present' => 0,
            'absent' => 0,
            'leave' => 0,
            'late' => 0,
            'half_day' => 0
        ];
        
        foreach ($records as $record) {
            $stats[$record->status]++;
        }
        
        $stats['percentage'] = round(($stats['present'] / $total) * 100, 2);
        
        return $stats;
    }

    /**
     * Get all staff attendance for date
     */
    public static function getStaffAttendanceForDate(string $date, int $schoolId): array
    {
        $staff = User::where('role', 'IN', ['teacher', 'admin'])
                    ->where('school_id', $schoolId)
                    ->where('is_active', true)
                    ->get();
        
        $attendance = [];
        
        foreach ($staff as $staffMember) {
            $record = static::where('staff_id', $staffMember->id)
                           ->where('attendance_date', $date)
                           ->first();
            
            $attendance[] = [
                'staff' => $staffMember,
                'status' => $record ? $record->status : 'not_marked',
                'check_in_time' => $record ? $record->check_in_time : null,
                'check_out_time' => $record ? $record->check_out_time : null,
                'remarks' => $record ? $record->remarks : null
            ];
        }
        
        return $attendance;
    }

    /**
     * Bulk mark attendance
     */
    public static function bulkMarkAttendance(array $attendanceData, int $markedBy): array
    {
        $results = [];
        
        foreach ($attendanceData as $data) {
            try {
                $attendance = static::markAttendance(
                    $data['staff_id'],
                    $data['date'],
                    $data['status'],
                    $markedBy,
                    $data['check_in_time'] ?? null,
                    $data['check_out_time'] ?? null,
                    $data['remarks'] ?? null
                );
                
                $results[] = [
                    'success' => true,
                    'staff_id' => $data['staff_id'],
                    'attendance' => $attendance
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'success' => false,
                    'staff_id' => $data['staff_id'],
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    /**
     * Validate staff attendance data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'staff_id' => 'required|integer|exists:users,id',
            'attendance_date' => 'required|date',
            'status' => 'required|in:present,absent,leave,late,half_day',
            'marked_by' => 'required|integer|exists:users,id',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}