<?php

namespace App\Models;

use App\Core\Model;

/**
 * Exam Model
 * Represents examinations in the school
 */
class Exam extends Model
{
    protected $table = 'exams';
    
    protected $fillable = [
        'name',
        'exam_type',
        'class_id',
        'start_date',
        'end_date',
        'total_marks',
        'passing_marks',
        'school_id',
        'is_active'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get exam class
     */
    public function class(): ?SchoolClass
    {
        return SchoolClass::find($this->class_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get exam results
     */
    public function results()
    {
        return ExamResult::where('exam_id', $this->id);
    }

    /**
     * Check if exam is active
     */
    public function isActive(): bool
    {
        return $this->is_active && 
               strtotime($this->start_date) <= time() && 
               strtotime($this->end_date) >= time();
    }

    /**
     * Validate exam data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:200',
            'exam_type' => 'required|in:unit_test,mid_term,final,annual',
            'class_id' => 'required|integer|exists:classes,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'total_marks' => 'required|integer|min:1',
            'passing_marks' => 'required|integer|min:1',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}