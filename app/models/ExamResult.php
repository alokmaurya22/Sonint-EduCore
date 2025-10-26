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
        'max_marks',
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
        if ($this->max_marks == 0) {
            return 0.0;
        }
        
        return ($this->marks_obtained / $this->max_marks) * 100;
    }

    /**
     * Check if passed
     */
    public function isPassed(float $passingPercentage = 40.0): bool
    {
        return $this->getPercentage() >= $passingPercentage;
    }

    /**
     * Calculate and set grade based on percentage
     */
    public function calculateGrade(): string
    {
        $percentage = $this->getPercentage();
        
        if ($percentage >= 90) {
            $grade = 'A+';
        } elseif ($percentage >= 80) {
            $grade = 'A';
        } elseif ($percentage >= 70) {
            $grade = 'B+';
        } elseif ($percentage >= 60) {
            $grade = 'B';
        } elseif ($percentage >= 50) {
            $grade = 'C+';
        } elseif ($percentage >= 40) {
            $grade = 'C';
        } elseif ($percentage >= 35) {
            $grade = 'D';
        } else {
            $grade = 'F';
        }
        
        $this->grade = $grade;
        return $grade;
    }

    /**
     * Get grade points for GPA calculation
     */
    public function getGradePoints(): float
    {
        $gradePoints = [
            'A+' => 4.0,
            'A' => 3.7,
            'B+' => 3.3,
            'B' => 3.0,
            'C+' => 2.7,
            'C' => 2.0,
            'D' => 1.0,
            'F' => 0.0
        ];
        
        return $gradePoints[$this->grade] ?? 0.0;
    }

    /**
     * Get student's total marks for an exam
     */
    public static function getStudentExamTotal(int $studentId, int $examId): array
    {
        $results = static::where('student_id', '=', $studentId)
                         ->where('exam_id', '=', $examId)
                         ->get();
        
        $totalObtained = 0;
        $totalMax = 0;
        $subjects = [];
        
        foreach ($results as $result) {
            $totalObtained += $result['marks_obtained'];
            $totalMax += $result['max_marks'];
            $subjects[] = [
                'subject_id' => $result['subject_id'],
                'marks_obtained' => $result['marks_obtained'],
                'max_marks' => $result['max_marks'],
                'percentage' => $result['max_marks'] > 0 ? ($result['marks_obtained'] / $result['max_marks']) * 100 : 0,
                'grade' => $result['grade']
            ];
        }
        
        $overallPercentage = $totalMax > 0 ? ($totalObtained / $totalMax) * 100 : 0;
        
        return [
            'total_obtained' => $totalObtained,
            'total_max' => $totalMax,
            'percentage' => round($overallPercentage, 2),
            'subjects' => $subjects,
            'overall_grade' => static::calculateOverallGrade($overallPercentage)
        ];
    }

    /**
     * Calculate overall grade based on percentage
     */
    public static function calculateOverallGrade(float $percentage): string
    {
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B+';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C+';
        if ($percentage >= 40) return 'C';
        if ($percentage >= 35) return 'D';
        return 'F';
    }

    /**
     * Get class rankings for an exam
     */
    public static function getClassRankings(int $examId, int $classId): array
    {
        $results = static::where('exam_id', '=', $examId)->get();
        $studentTotals = [];
        
        foreach ($results as $result) {
            $studentId = $result['student_id'];
            if (!isset($studentTotals[$studentId])) {
                $studentTotals[$studentId] = [
                    'student_id' => $studentId,
                    'total_obtained' => 0,
                    'total_max' => 0
                ];
            }
            $studentTotals[$studentId]['total_obtained'] += $result['marks_obtained'];
            $studentTotals[$studentId]['total_max'] += $result['max_marks'];
        }
        
        // Calculate percentages and sort
        foreach ($studentTotals as &$student) {
            $student['percentage'] = $student['total_max'] > 0 ? 
                ($student['total_obtained'] / $student['total_max']) * 100 : 0;
        }
        
        // Sort by percentage descending
        usort($studentTotals, function($a, $b) {
            return $b['percentage'] <=> $a['percentage'];
        });
        
        // Add ranks
        $rank = 1;
        foreach ($studentTotals as $index => &$student) {
            if ($index > 0 && $student['percentage'] < $studentTotals[$index - 1]['percentage']) {
                $rank = $index + 1;
            }
            $student['rank'] = $rank;
        }
        
        return $studentTotals;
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
            'max_marks' => 'required|numeric|min:1',
            'grade' => 'string|max:5',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}