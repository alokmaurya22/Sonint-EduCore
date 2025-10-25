<?php

namespace App\Models;

use App\Core\Model;

/**
 * Subject Model
 * Represents academic subjects in the school
 */
class Subject extends Model
{
    protected $table = 'subjects';
    
    protected $fillable = [
        'name',
        'code',
        'class_id',
        'teacher_id',
        'credits',
        'school_id',
        'is_active'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get subject class
     */
    public function class(): ?SchoolClass
    {
        return SchoolClass::find($this->class_id);
    }

    /**
     * Get subject teacher
     */
    public function teacher(): ?User
    {
        return User::find($this->teacher_id);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get exam results for this subject
     */
    public function examResults()
    {
        return ExamResult::where('subject_id', $this->id);
    }

    /**
     * Validate subject data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20|unique:subjects,code,' . ($this->id ?? 'NULL'),
            'class_id' => 'required|integer|exists:classes,id',
            'teacher_id' => 'integer|exists:users,id',
            'credits' => 'integer|min:1|max:10',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}