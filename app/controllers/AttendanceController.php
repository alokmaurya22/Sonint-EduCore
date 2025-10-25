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