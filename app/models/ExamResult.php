<?php

namespace App\Models;

use App\Core\Model;

/**
 * ExamResult Model
 * Represents exam results for students
 */
class ExamResult extends Model
{
    protected $table = 'exam_results';
    
    protected $fillable = [
        'student_id',
        'exam_id',
        'subject_id',
        'marks_obtained',
        'total_marks',
        'grade',
        'remarks',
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
     * Get exam
     */
    public function exam(): ?Exam
    {
        return Exam::find($this->exam_id);
    }

    /**
     * Get subject
     */
    public function subject(): ?Subject
    {
        return Subject::find($this->subject_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Calculate percentage
     */
    public function getPercentage(): float
    {
        if ($this->total_marks == 0) {
            return 0.0;
        }
        
        return ($this->marks_obtained / $this->total_marks) * 100;
    }

    /**
     * Check if passed
     */
    public function isPassed(float $passingPercentage = 40.0): bool
    {
        return $this->getPercentage() >= $passingPercentage;
    }

    /**
     * Validate exam result data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'student_id' => 'required|integer|exists:students,id',
            'exam_id' => 'required|integer|exists:exams,id',
            'subject_id' => 'required|integer|exists:subjects,id',
            'marks_obtained' => 'required|numeric|min:0',
            'total_marks' => 'required|numeric|min:1',
            'grade' => 'string|max:5',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}