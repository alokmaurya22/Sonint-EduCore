<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\Subject;
use App\Core\Database;
use Exception;

/**
 * ExamService
 * Handles exam scheduling, conflict detection, and grade calculations
 */
class ExamService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Create exam with conflict detection
     */
    public function createExam(array $examData): array
    {
        // Validate exam data
        $exam = new Exam($this->db);
        $validation = $exam->validate();
        
        if (!empty($validation)) {
            return [
                'success' => false,
                'errors' => $validation,
                'message' => 'Validation failed'
            ];
        }

        // Fill exam data
        $exam->fill($examData);
        
        // Check for conflicts
        $conflicts = $exam->hasConflicts();
        
        if (!empty($conflicts)) {
            return [
                'success' => false,
                'conflicts' => $conflicts,
                'message' => 'Exam schedule conflicts detected'
            ];
        }

        // Save exam
        if ($exam->save()) {
            return [
                'success' => true,
                'exam' => $exam->toArray(),
                'message' => 'Exam created successfully'
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to create exam'
        ];
    }

    /**
     * Update exam with conflict detection
     */
    public function updateExam(int $examId, array $examData): array
    {
        $exam = Exam::find($examId);
        
        if (!$exam) {
            return [
                'success' => false,
                'message' => 'Exam not found'
            ];
        }

        // Fill updated data
        $exam->fill($examData);
        
        // Check for conflicts
        $conflicts = $exam->hasConflicts();
        
        if (!empty($conflicts)) {
            return [
                'success' => false,
                'conflicts' => $conflicts,
                'message' => 'Exam schedule conflicts detected'
            ];
        }

        // Save exam
        if ($exam->save()) {
            return [
                'success' => true,
                'exam' => $exam->toArray(),
                'message' => 'Exam updated successfully'
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to update exam'
        ];
    }

    /**
     * Get exam schedule for a class
     */
    public function getClassExamSchedule(int $classId, int $schoolId, string $startDate = null, string $endDate = null): array
    {
        $query = Exam::where('class_id', '=', $classId)->where('school_id', '=', $schoolId);
        
        if ($startDate) {
            $query = $query->where('start_date', '>=', $startDate);
        }
        
        if ($endDate) {
            $query = $query->where('end_date', '<=', $endDate);
        }
        
        $exams = $query->orderBy('start_date')->get();
        
        $schedule = [];
        foreach ($exams as $examData) {
            $exam = new Exam($this->db);
            $exam = $exam->newFromBuilder($examData);
            
            $schedule[] = [
                'id' => $exam->id,
                'name' => $exam->name,
                'exam_type' => $exam->exam_type,
                'start_date' => $exam->start_date,
                'end_date' => $exam->end_date,
                'max_marks' => $exam->max_marks,
                'passing_marks' => $exam->passing_marks,
                'is_published' => $exam->is_published,
                'is_active' => $exam->isActive(),
                'statistics' => $exam->getStatistics()
            ];
        }
        
        return $schedule;
    }

    /**
     * Check for scheduling conflicts
     */
    public function checkScheduleConflicts(array $examData, int $excludeExamId = null): array
    {
        $exam = new Exam($this->db);
        $exam->fill($examData);
        
        if ($excludeExamId) {
            $exam->id = $excludeExamId;
        }
        
        return $exam->hasConflicts();
    }

    /**
     * Generate exam timetable
     */
    public function generateExamTimetable(int $classId, int $schoolId, array $subjects, string $startDate, int $daysGap = 1): array
    {
        $timetable = [];
        $currentDate = new \DateTime($startDate);
        
        foreach ($subjects as $subject) {
            // Skip weekends
            while ($currentDate->format('N') >= 6) {
                $currentDate->add(new \DateInterval('P1D'));
            }
            
            $timetable[] = [
                'subject_id' => $subject['id'],
                'subject_name' => $subject['name'],
                'exam_date' => $currentDate->format('Y-m-d'),
                'start_time' => '10:00:00',
                'end_time' => '13:00:00',
                'duration' => '3 hours'
            ];
            
            // Add gap days
            $currentDate->add(new \DateInterval('P' . ($daysGap + 1) . 'D'));
        }
        
        return $timetable;
    }

    /**
     * Input marks for multiple students
     */
    public function inputMarks(int $examId, int $subjectId, array $marksData): array
    {
        $this->db->beginTransaction();
        
        try {
            $results = [];
            $errors = [];
            
            foreach ($marksData as $studentId => $marks) {
                $examResult = ExamResult::where('exam_id', '=', $examId)
                                      ->where('student_id', '=', $studentId)
                                      ->where('subject_id', '=', $subjectId)
                                      ->first();
                
                if ($examResult) {
                    $result = new ExamResult($this->db);
                    $result = $result->newFromBuilder($examResult);
                } else {
                    $result = new ExamResult($this->db);
                }
                
                $result->fill([
                    'exam_id' => $examId,
                    'student_id' => $studentId,
                    'subject_id' => $subjectId,
                    'marks_obtained' => $marks['obtained'],
                    'max_marks' => $marks['max'],
                    'school_id' => $marks['school_id']
                ]);
                
                // Calculate and set grade
                $result->calculateGrade();
                
                if ($result->save()) {
                    $results[] = $result->toArray();
                } else {
                    $errors[] = "Failed to save marks for student ID: {$studentId}";
                }
            }
            
            if (empty($errors)) {
                $this->db->commit();
                return [
                    'success' => true,
                    'results' => $results,
                    'message' => 'Marks saved successfully'
                ];
            } else {
                $this->db->rollback();
                return [
                    'success' => false,
                    'errors' => $errors,
                    'message' => 'Some marks could not be saved'
                ];
            }
            
        } catch (Exception $e) {
            $this->db->rollback();
            return [
                'success' => false,
                'message' => 'Error saving marks: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Calculate class rankings for an exam
     */
    public function calculateClassRankings(int $examId): array
    {
        $exam = Exam::find($examId);
        
        if (!$exam) {
            return [
                'success' => false,
                'message' => 'Exam not found'
            ];
        }
        
        $rankings = ExamResult::getClassRankings($examId, $exam->class_id);
        
        // Add student details
        foreach ($rankings as &$ranking) {
            $student = Student::find($ranking['student_id']);
            if ($student) {
                $ranking['student_name'] = $student->first_name . ' ' . $student->last_name;
                $ranking['roll_number'] = $student->roll_number;
                $ranking['admission_number'] = $student->admission_number;
            }
        }
        
        return [
            'success' => true,
            'rankings' => $rankings,
            'exam' => $exam->toArray()
        ];
    }

    /**
     * Get student performance analysis
     */
    public function getStudentPerformanceAnalysis(int $studentId, int $examId): array
    {
        $student = Student::find($studentId);
        $exam = Exam::find($examId);
        
        if (!$student || !$exam) {
            return [
                'success' => false,
                'message' => 'Student or exam not found'
            ];
        }
        
        $performance = ExamResult::getStudentExamTotal($studentId, $examId);
        $classRankings = ExamResult::getClassRankings($examId, $exam->class_id);
        
        // Find student's rank
        $studentRank = null;
        foreach ($classRankings as $ranking) {
            if ($ranking['student_id'] == $studentId) {
                $studentRank = $ranking['rank'];
                break;
            }
        }
        
        return [
            'success' => true,
            'student' => $student->toArray(),
            'exam' => $exam->toArray(),
            'performance' => $performance,
            'rank' => $studentRank,
            'total_students' => count($classRankings)
        ];
    }

    /**
     * Get exam statistics and analytics
     */
    public function getExamAnalytics(int $examId): array
    {
        $exam = Exam::find($examId);
        
        if (!$exam) {
            return [
                'success' => false,
                'message' => 'Exam not found'
            ];
        }
        
        $statistics = $exam->getStatistics();
        $rankings = ExamResult::getClassRankings($examId, $exam->class_id);
        
        // Subject-wise analysis
        $subjects = Subject::where('class_id', '=', $exam->class_id)
                          ->where('school_id', '=', $exam->school_id)
                          ->get();
        
        $subjectAnalysis = [];
        foreach ($subjects as $subjectData) {
            $subject = new Subject($this->db);
            $subject = $subject->newFromBuilder($subjectData);
            
            $subjectResults = ExamResult::where('exam_id', '=', $examId)
                                      ->where('subject_id', '=', $subject->id)
                                      ->get();
            
            if (!empty($subjectResults)) {
                $totalMarks = array_sum(array_column($subjectResults, 'marks_obtained'));
                $maxMarks = array_sum(array_column($subjectResults, 'max_marks'));
                $avgPercentage = $maxMarks > 0 ? ($totalMarks / $maxMarks) * 100 : 0;
                
                $subjectAnalysis[] = [
                    'subject_id' => $subject->id,
                    'subject_name' => $subject->name,
                    'total_students' => count($subjectResults),
                    'average_percentage' => round($avgPercentage, 2),
                    'highest_marks' => max(array_column($subjectResults, 'marks_obtained')),
                    'lowest_marks' => min(array_column($subjectResults, 'marks_obtained'))
                ];
            }
        }
        
        return [
            'success' => true,
            'exam' => $exam->toArray(),
            'statistics' => $statistics,
            'subject_analysis' => $subjectAnalysis,
            'top_performers' => array_slice($rankings, 0, 10)
        ];
    }

    /**
     * Publish exam results
     */
    public function publishExamResults(int $examId): array
    {
        $exam = Exam::find($examId);
        
        if (!$exam) {
            return [
                'success' => false,
                'message' => 'Exam not found'
            ];
        }
        
        $exam->is_published = true;
        
        if ($exam->save()) {
            return [
                'success' => true,
                'message' => 'Exam results published successfully'
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to publish exam results'
        ];
    }
}