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
        'max_marks',
        'passing_marks',
        'school_id',
        'is_published'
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
        return strtotime($this->start_date) <= time() && 
               strtotime($this->end_date) >= time();
    }

    /**
     * Check if exam is published
     */
    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    /**
     * Get exam subjects
     */
    public function subjects()
    {
        return Subject::where('class_id', '=', $this->class_id)->where('school_id', '=', $this->school_id);
    }

    /**
     * Get all students for this exam
     */
    public function students()
    {
        return Student::where('class_id', '=', $this->class_id)
                     ->where('school_id', '=', $this->school_id)
                     ->where('status', '=', 'active');
    }

    /**
     * Check for scheduling conflicts with other exams
     */
    public function hasConflicts(): array
    {
        $conflicts = [];
        
        // Check for date overlaps with other exams in the same class
        $conflictingExams = static::where('class_id', '=', $this->class_id)
            ->where('school_id', '=', $this->school_id)
            ->where('id', '!=', $this->id ?? 0)
            ->get();
        
        foreach ($conflictingExams as $exam) {
            if ($this->datesOverlap($exam)) {
                $conflicts[] = [
                    'exam_id' => $exam['id'],
                    'exam_name' => $exam['name'],
                    'conflict_type' => 'date_overlap',
                    'start_date' => $exam['start_date'],
                    'end_date' => $exam['end_date']
                ];
            }
        }
        
        return $conflicts;
    }

    /**
     * Check if dates overlap with another exam
     */
    private function datesOverlap($otherExam): bool
    {
        $thisStart = strtotime($this->start_date);
        $thisEnd = strtotime($this->end_date);
        $otherStart = strtotime($otherExam['start_date']);
        $otherEnd = strtotime($otherExam['end_date']);
        
        return ($thisStart <= $otherEnd) && ($thisEnd >= $otherStart);
    }

    /**
     * Calculate overall exam statistics
     */
    public function getStatistics(): array
    {
        $results = ExamResult::where('exam_id', '=', $this->id)->get();
        
        if (empty($results)) {
            return [
                'total_students' => 0,
                'appeared_students' => 0,
                'passed_students' => 0,
                'failed_students' => 0,
                'pass_percentage' => 0,
                'average_percentage' => 0,
                'highest_percentage' => 0,
                'lowest_percentage' => 0
            ];
        }
        
        $totalStudents = count($this->students()->get());
        $appearedStudents = count(array_unique(array_column($results, 'student_id')));
        
        $studentTotals = [];
        foreach ($results as $result) {
            $studentId = $result['student_id'];
            if (!isset($studentTotals[$studentId])) {
                $studentTotals[$studentId] = ['obtained' => 0, 'total' => 0];
            }
            $studentTotals[$studentId]['obtained'] += $result['marks_obtained'];
            $studentTotals[$studentId]['total'] += $result['max_marks'];
        }
        
        $percentages = [];
        $passedCount = 0;
        
        foreach ($studentTotals as $totals) {
            $percentage = ($totals['total'] > 0) ? ($totals['obtained'] / $totals['total']) * 100 : 0;
            $percentages[] = $percentage;
            
            if ($percentage >= (($this->passing_marks / $this->max_marks) * 100)) {
                $passedCount++;
            }
        }
        
        return [
            'total_students' => $totalStudents,
            'appeared_students' => $appearedStudents,
            'passed_students' => $passedCount,
            'failed_students' => $appearedStudents - $passedCount,
            'pass_percentage' => $appearedStudents > 0 ? round(($passedCount / $appearedStudents) * 100, 2) : 0,
            'average_percentage' => !empty($percentages) ? round(array_sum($percentages) / count($percentages), 2) : 0,
            'highest_percentage' => !empty($percentages) ? round(max($percentages), 2) : 0,
            'lowest_percentage' => !empty($percentages) ? round(min($percentages), 2) : 0
        ];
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
            'max_marks' => 'required|integer|min:1',
            'passing_marks' => 'required|integer|min:1',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}