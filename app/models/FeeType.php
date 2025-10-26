<?php

namespace App\Models;

use App\Core\Model;

/**
 * FeeType Model
 * Manages different types of fees and their configurations
 */
class FeeType extends Model
{
    protected $table = 'fee_types';
    
    protected $fillable = [
        'name',
        'code',
        'description',
        'default_amount',
        'penalty_rate',
        'is_recurring',
        'recurrence_period',
        'is_active',
        'school_id'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get fees of this type
     */
    public function fees(): array
    {
        return Fee::where('fee_type', $this->code)->get();
    }

    /**
     * Check if fee type is active
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Check if fee type is recurring
     */
    public function isRecurring(): bool
    {
        return (bool) $this->is_recurring;
    }

    /**
     * Create fees for all students of a class
     */
    public function createFeesForClass(int $classId, string $dueDate, float $amount = null): array
    {
        $amount = $amount ?? $this->default_amount;
        $students = Student::where('class_id', $classId)
                          ->where('school_id', $this->school_id)
                          ->where('status', 'active')
                          ->get();

        $createdFees = [];
        
        foreach ($students as $student) {
            $fee = Fee::create([
                'student_id' => $student->id,
                'fee_type' => $this->code,
                'amount' => $amount,
                'due_date' => $dueDate,
                'description' => $this->description,
                'school_id' => $this->school_id
            ]);
            
            $createdFees[] = $fee;
        }

        return $createdFees;
    }

    /**
     * Create fees for all students in school
     */
    public function createFeesForAllStudents(string $dueDate, float $amount = null): array
    {
        $amount = $amount ?? $this->default_amount;
        $students = Student::where('school_id', $this->school_id)
                          ->where('status', 'active')
                          ->get();

        $createdFees = [];
        
        foreach ($students as $student) {
            $fee = Fee::create([
                'student_id' => $student->id,
                'fee_type' => $this->code,
                'amount' => $amount,
                'due_date' => $dueDate,
                'description' => $this->description,
                'school_id' => $this->school_id
            ]);
            
            $createdFees[] = $fee;
        }

        return $createdFees;
    }

    /**
     * Get active fee types for school
     */
    public static function getActiveForSchool(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('is_active', 1)
                    ->get();
    }

    /**
     * Get recurring fee types
     */
    public static function getRecurringForSchool(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('is_recurring', 1)
                    ->where('is_active', 1)
                    ->get();
    }

    /**
     * Validate fee type data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20|unique:fee_types,code',
            'default_amount' => 'required|numeric|min:0',
            'penalty_rate' => 'numeric|min:0|max:100',
            'is_recurring' => 'boolean',
            'recurrence_period' => 'in:monthly,quarterly,annually',
            'is_active' => 'boolean',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}