<?php

namespace App\Models;

use App\Core\Model;

/**
 * Student Model
 * Represents student records and profiles
 */
class Student extends Model
{
    protected $table = 'students';
    
    protected $fillable = [
        'user_id',
        'admission_number',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'class_id',
        'section_id',
        'roll_number',
        'photo_path',
        'guardian_name',
        'guardian_phone',
        'guardian_email',
        'address',
        'admission_date',
        'status',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get student's full name
     */
    public function getFullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Get student's user account
     */
    public function user(): ?User
    {
        return $this->user_id ? User::find($this->user_id) : null;
    }

    /**
     * Get student's school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get student's class
     */
    public function class(): ?SchoolClass
    {
        return $this->class_id ? SchoolClass::find($this->class_id) : null;
    }

    /**
     * Get student's section
     */
    public function section(): ?Section
    {
        return $this->section_id ? Section::find($this->section_id) : null;
    }

    /**
     * Get student's attendance records
     */
    public function attendance()
    {
        return Attendance::where('student_id', $this->id);
    }

    /**
     * Get student's fee records
     */
    public function fees()
    {
        return Fee::where('student_id', $this->id);
    }

    /**
     * Get student's exam results
     */
    public function examResults()
    {
        return ExamResult::where('student_id', $this->id);
    }

    /**
     * Check if student is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Get student's age
     */
    public function getAge(): int
    {
        return (int) date_diff(date_create($this->date_of_birth), date_create('today'))->y;
    }

    /**
     * Generate admission number
     */
    public static function generateAdmissionNumber(int $schoolId): string
    {
        $year = date('Y');
        $school = School::find($schoolId);
        $prefix = $school ? strtoupper(substr($school->code, 0, 3)) : 'SCH';
        
        // Get last admission number for this year
        $lastStudent = static::where('school_id', $schoolId)
                           ->where('admission_number', 'LIKE', "{$prefix}{$year}%")
                           ->orderBy('admission_number', 'DESC')
                           ->first();
        
        if ($lastStudent) {
            $lastNumber = (int) substr($lastStudent->admission_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return $prefix . $year . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Find student by admission number
     */
    public static function findByAdmissionNumber(string $admissionNumber): ?self
    {
        return static::where('admission_number', $admissionNumber)->first();
    }

    /**
     * Get students by class
     */
    public static function byClass(int $classId, int $sectionId = null): array
    {
        $query = static::where('class_id', $classId)->where('status', 'active');
        
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }
        
        return $query->orderBy('roll_number')->get();
    }

    /**
     * Search students
     */
    public static function search(string $term, int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where(function($query) use ($term) {
                        $query->where('first_name', 'LIKE', "%{$term}%")
                              ->orWhere('last_name', 'LIKE', "%{$term}%")
                              ->orWhere('admission_number', 'LIKE', "%{$term}%");
                    })
                    ->where('status', 'active')
                    ->limit(20)
                    ->get();
    }

    /**
     * Promote student to next class
     */
    public function promote(int $newClassId, int $newSectionId = null): bool
    {
        $this->class_id = $newClassId;
        $this->section_id = $newSectionId;
        $this->roll_number = null; // Will be assigned later
        
        return $this->save();
    }

    /**
     * Validate student data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'admission_number' => 'required|string|max:50|unique:students,admission_number,' . ($this->id ?? 'NULL'),
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'date_of_birth' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'guardian_name' => 'required|string|max:200',
            'guardian_phone' => 'required|string|max:20',
            'guardian_email' => 'email|max:100',
            'admission_date' => 'required|date',
            'school_id' => 'required|integer|exists:schools,id',
            'status' => 'in:active,transferred,graduated,dropped'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}