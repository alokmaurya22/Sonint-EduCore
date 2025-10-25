<?php

namespace App\Models;

use App\Core\Model;

/**
 * Section Model
 * Represents sections within a class (e.g., Class 5-A, Class 5-B)
 */
class Section extends Model
{
    protected $table = 'sections';
    
    protected $fillable = [
        'name',
        'class_id',
        'capacity',
        'school_id',
        'is_active'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Get section's class
     */
    public function class(): ?SchoolClass
    {
        return SchoolClass::find($this->class_id);
    }

    /**
     * Get section students
     */
    public function students()
    {
        return Student::where('section_id', $this->id)->where('status', 'active');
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
     * Check if section is full
     */
    public function isFull(): bool
    {
        if (!$this->capacity) {
            return false;
        }
        
        return $this->getStudentCount() >= $this->capacity;
    }

    /**
     * Get available capacity
     */
    public function getAvailableCapacity(): int
    {
        if (!$this->capacity) {
            return PHP_INT_MAX;
        }
        
        return max(0, $this->capacity - $this->getStudentCount());
    }

    /**
     * Get full section name (Class + Section)
     */
    public function getFullName(): string
    {
        $class = $this->class();
        return $class ? $class->name . ' - ' . $this->name : $this->name;
    }

    /**
     * Validate section data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:50',
            'class_id' => 'required|integer|exists:classes,id',
            'capacity' => 'integer|min:1|max:100',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}