<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SchoolClass;
use App\Services\ExamService;
use App\Services\MarksheetService;
use App\Core\Session;

/**
 * ExamController
 * Handles exam management, scheduling, and results
 */
class ExamController extends Controller
{
    private ExamService $examService;
    private MarksheetService $marksheetService;

    public function __construct()
    {
        parent::__construct();
        $this->examService = new ExamService($this->db);
        $this->marksheetService = new MarksheetService($this->db);
        
        // Ensure user is authenticated
        if (!Session::get('user_id')) {
            $this->redirect('/auth/login');
        }
    }

    /**
     * Display exam dashboard
     */
    public function index(): void
    {
        $schoolId = Session::get('school_id');
        $userRole = Session::get('role');
        
        // Get all classes for the school
        $classes = SchoolClass::where('school_id', '=', $schoolId)->where('is_active', '=', true)->get();
        
        $examsByClass = [];
        foreach ($classes as $classData) {
            $class = new SchoolClass($this->db);
            $class = $class->newFromBuilder($classData);
            
            $exams = $this->examService->getClassExamSchedule($class->id, $schoolId);
            $examsByClass[] = [
                'class' => $class->toArray(),
                'exams' => $exams
            ];
        }
        
        $this->render('exams/dashboard', [
            'title' => 'Exam Management',
            'examsByClass' => $examsByClass,
            'userRole' => $userRole
        ]);
    }

    /**
     * Show create exam form
     */
    public function create(): void
    {
        $schoolId = Session::get('school_id');
        
        // Get classes and subjects
        $classes = SchoolClass::where('school_id', '=', $schoolId)->where('is_active', '=', true)->get();
        
        $this->render('exams/create', [
            'title' => 'Create Exam',
            'classes' => $classes
        ]);
    }

    /**
     * Store new exam
     */
    public function store(): void
    {
        $schoolId = Session::get('school_id');
        
        $examData = [
            'name' => $this->request->post('name'),
            'exam_type' => $this->request->post('exam_type'),
            'class_id' => (int) $this->request->post('class_id'),
            'start_date' => $this->request->post('start_date'),
            'end_date' => $this->request->post('end_date'),
            'max_marks' => (int) $this->request->post('max_marks'),
            'passing_marks' => (int) $this->request->post('passing_marks'),
            'school_id' => $schoolId
        ];
        
        $result = $this->examService->createExam($examData);
        
        if ($result['success']) {
            Session::setFlash('success', $result['message']);
            $this->redirect('/exams');
        } else {
            Session::setFlash('error', $result['message']);
            
            if (isset($result['conflicts'])) {
                Session::set('exam_conflicts', $result['conflicts']);
            }
            
            if (isset($result['errors'])) {
                Session::set('validation_errors', $result['errors']);
            }
            
            $this->redirect('/exams/create');
        }
    }

    /**
     * Show exam details
     */
    public function show(int $id): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }
        
        $analytics = $this->examService->getExamAnalytics($id);
        $rankings = $this->examService->calculateClassRankings($id);
        
        $this->render('exams/show', [
            'title' => 'Exam Details - ' . $exam->name,
            'exam' => $exam->toArray(),
            'analytics' => $analytics,
            'rankings' => $rankings
        ]);
    }

    /**
     * Show edit exam form
     */
    public function edit(int $id): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }
        
        $schoolId = Session::get('school_id');
        $classes = SchoolClass::where('school_id', '=', $schoolId)->where('is_active', '=', true)->get();
        
        $this->render('exams/edit', [
            'title' => 'Edit Exam - ' . $exam->name,
            'exam' => $exam->toArray(),
            'classes' => $classes
        ]);
    }

    /**
     * Update exam
     */
    public function update(int $id): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }
        
        $examData = [
            'name' => $this->request->post('name'),
            'exam_type' => $this->request->post('exam_type'),
            'class_id' => (int) $this->request->post('class_id'),
            'start_date' => $this->request->post('start_date'),
            'end_date' => $this->request->post('end_date'),
            'max_marks' => (int) $this->request->post('max_marks'),
            'passing_marks' => (int) $this->request->post('passing_marks')
        ];
        
        $result = $this->examService->updateExam($id, $examData);
        
        if ($result['success']) {
            Session::setFlash('success', $result['message']);
            $this->redirect('/exams/' . $id);
        } else {
            Session::setFlash('error', $result['message']);
            
            if (isset($result['conflicts'])) {
                Session::set('exam_conflicts', $result['conflicts']);
            }
            
            $this->redirect('/exams/' . $id . '/edit');
        }
    }

    /**
     * Delete exam
     */
    public function delete(int $id): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }
        
        if ($exam->delete()) {
            Session::setFlash('success', 'Exam deleted successfully');
        } else {
            Session::setFlash('error', 'Failed to delete exam');
        }
        
        $this->redirect('/exams');
    }

    /**
     * Show marks entry form
     */
    public function marksEntry(int $id): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }
        
        // Get subjects for the class
        $subjects = Subject::where('class_id', '=', $exam->class_id)
                          ->where('school_id', '=', $exam->school_id)
                          ->where('is_active', '=', true)
                          ->get();
        
        // Get students for the class
        $students = Student::where('class_id', '=', $exam->class_id)
                          ->where('school_id', '=', $exam->school_id)
                          ->where('status', '=', 'active')
                          ->orderBy('roll_number')
                          ->get();
        
        $this->render('exams/marks_entry', [
            'title' => 'Marks Entry - ' . $exam->name,
            'exam' => $exam->toArray(),
            'subjects' => $subjects,
            'students' => $students
        ]);
    }

    /**
     * Save marks
     */
    public function saveMarks(int $id): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            $this->jsonResponse(['success' => false, 'message' => 'Exam not found']);
            return;
        }
        
        $subjectId = (int) $this->request->post('subject_id');
        $marksData = $this->request->post('marks', []);
        
        // Prepare marks data with school_id
        $processedMarks = [];
        foreach ($marksData as $studentId => $marks) {
            $processedMarks[$studentId] = [
                'obtained' => (float) $marks['obtained'],
                'max' => (float) $marks['max'],
                'school_id' => $exam->school_id
            ];
        }
        
        $result = $this->examService->inputMarks($id, $subjectId, $processedMarks);
        
        $this->jsonResponse($result);
    }

    /**
     * Get existing marks for a subject
     */
    public function getMarks(int $id, int $subjectId): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            $this->jsonResponse(['success' => false, 'message' => 'Exam not found']);
            return;
        }
        
        $results = ExamResult::where('exam_id', '=', $id)
                           ->where('subject_id', '=', $subjectId)
                           ->get();
        
        $marks = [];
        foreach ($results as $result) {
            $marks[$result['student_id']] = [
                'obtained' => $result['marks_obtained'],
                'max' => $result['max_marks'],
                'grade' => $result['grade']
            ];
        }
        
        $this->jsonResponse([
            'success' => true,
            'marks' => $marks
        ]);
    }

    /**
     * Check schedule conflicts
     */
    public function checkConflicts(): void
    {
        $examData = [
            'class_id' => (int) $this->request->post('class_id'),
            'start_date' => $this->request->post('start_date'),
            'end_date' => $this->request->post('end_date'),
            'school_id' => Session::get('school_id')
        ];
        
        $excludeId = $this->request->post('exclude_id') ? (int) $this->request->post('exclude_id') : null;
        
        $conflicts = $this->examService->checkScheduleConflicts($examData, $excludeId);
        
        $this->jsonResponse([
            'success' => true,
            'conflicts' => $conflicts
        ]);
    }

    /**
     * Generate exam timetable
     */
    public function generateTimetable(): void
    {
        $classId = (int) $this->request->post('class_id');
        $schoolId = Session::get('school_id');
        $startDate = $this->request->post('start_date');
        $daysGap = (int) $this->request->post('days_gap', 1);
        
        // Get subjects for the class
        $subjects = Subject::where('class_id', '=', $classId)
                          ->where('school_id', '=', $schoolId)
                          ->where('is_active', '=', true)
                          ->get();
        
        $timetable = $this->examService->generateExamTimetable($classId, $schoolId, $subjects, $startDate, $daysGap);
        
        $this->jsonResponse([
            'success' => true,
            'timetable' => $timetable
        ]);
    }

    /**
     * Publish exam results
     */
    public function publishResults(int $id): void
    {
        $exam = Exam::find($id);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            $this->jsonResponse(['success' => false, 'message' => 'Exam not found']);
            return;
        }
        
        $result = $this->examService->publishExamResults($id);
        
        $this->jsonResponse($result);
    }

    /**
     * Get student performance
     */
    public function studentPerformance(int $examId, int $studentId): void
    {
        $result = $this->examService->getStudentPerformanceAnalysis($studentId, $examId);
        
        $this->jsonResponse($result);
    }

    /**
     * Generate and download student marksheet
     */
    public function downloadMarksheet(int $examId, int $studentId): void
    {
        $exam = Exam::find($examId);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }

        $result = $this->marksheetService->generateStudentMarksheet($examId, $studentId);
        
        if (!$result['success']) {
            Session::setFlash('error', $result['message']);
            $this->redirect('/exams/' . $examId);
        }

        $html = $this->marksheetService->generateMarksheetHTML($result['marksheet']);
        
        // Set headers for PDF download
        header('Content-Type: text/html; charset=UTF-8');
        header('Content-Disposition: inline; filename="marksheet_' . $studentId . '_' . $examId . '.html"');
        
        echo $html;
        exit;
    }

    /**
     * Download all marksheets for an exam
     */
    public function downloadAllMarksheets(int $examId): void
    {
        $exam = Exam::find($examId);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }

        $result = $this->marksheetService->generateClassMarksheet($examId);
        
        if (!$result['success']) {
            Session::setFlash('error', $result['message']);
            $this->redirect('/exams/' . $examId);
        }

        $html = $this->marksheetService->generateClassReportHTML($result['class_marksheet']);
        
        // Set headers for PDF download
        header('Content-Type: text/html; charset=UTF-8');
        header('Content-Disposition: inline; filename="class_report_' . $examId . '.html"');
        
        echo $html;
        exit;
    }

    /**
     * Export exam results to CSV
     */
    public function exportResults(int $examId): void
    {
        $exam = Exam::find($examId);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }

        $result = $this->marksheetService->exportResultsToCSV($examId);
        
        if (!$result['success']) {
            Session::setFlash('error', $result['message']);
            $this->redirect('/exams/' . $examId);
        }

        // Set headers for CSV download
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Output CSV
        $output = fopen('php://output', 'w');
        
        foreach ($result['csv_data'] as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }

    /**
     * Generate subject-wise performance report
     */
    public function subjectReport(int $examId, int $subjectId): void
    {
        $exam = Exam::find($examId);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }

        $result = $this->marksheetService->generateSubjectReport($examId, $subjectId);
        
        if (!$result['success']) {
            Session::setFlash('error', $result['message']);
            $this->redirect('/exams/' . $examId);
        }

        $this->render('exams/subject_report', [
            'title' => 'Subject Performance Report',
            'report' => $result['subject_report']
        ]);
    }

    /**
     * Show marksheet preview
     */
    public function marksheetPreview(int $examId, int $studentId): void
    {
        $exam = Exam::find($examId);
        
        if (!$exam || $exam->school_id != Session::get('school_id')) {
            Session::setFlash('error', 'Exam not found');
            $this->redirect('/exams');
        }

        $result = $this->marksheetService->generateStudentMarksheet($examId, $studentId);
        
        if (!$result['success']) {
            Session::setFlash('error', $result['message']);
            $this->redirect('/exams/' . $examId);
        }

        $this->render('exams/marksheet_preview', [
            'title' => 'Marksheet Preview',
            'marksheet' => $result['marksheet']
        ]);
    }
}