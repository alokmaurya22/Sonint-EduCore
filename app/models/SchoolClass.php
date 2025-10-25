<?php

namespace App\Models;

use App\Core\Model;

/**
 * SchoolClass Model
 * Represents academic classes/grades in the school
 */
class SchoolClass extends Model
{
    protected $table = 'classes';
    
    protected $fillable = [
        'name',
        'grade_level',
        'school_id',
        'is_active'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get class sections
     */
    public function sections()
    {
        return Section::where('class_id', $this->id);
    }

    /**
     * Get class students
     */
    public function students()
    {
        return Student::where('class_id', $this->id)->where('status', 'active');
    }

    /**
     * Get class subjects
     */
    public function subjects()
    {
        return Subject::where('class_id', $this->id)->where('is_active', true);
    }

    /**
     * Get school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get student count
     */
    public function getStudentCount(): int
    {
        return $this->students()->count();
    }

    /**
     * Validate class data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:100',
            'grade_level' => 'required|integer|min:1|max:12',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}