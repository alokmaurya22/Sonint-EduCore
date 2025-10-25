<?php

namespace App\Models;

use App\Core\Model;

/**
 * Fee Model
 * Represents fee records for students
 */
class Fee extends Model
{
    protected $table = 'fees';
    
    protected $fillable = [
        'student_id',
        'fee_type',
        'amount',
        'due_date',
        'status',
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
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Check if fee is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'pending' && strtotime($this->due_date) < time();
    }

    /**
     * Check if fee is paid
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Validate fee data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'student_id' => 'required|integer|exists:students,id',
            'fee_type' => 'required|in:tuition,exam,transport,library,other',
            'amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'status' => 'in:pending,paid,overdue,waived',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}