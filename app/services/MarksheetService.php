<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\Subject;
use App\Models\School;
use App\Core\Database;

/**
 * MarksheetService
 * Handles marksheet generation and performance reports
 */
class MarksheetService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Generate individual student marksheet
     */
    public function generateStudentMarksheet(int $examId, int $studentId): array
    {
        $exam = Exam::find($examId);
        $student = Student::find($studentId);

        if (!$exam || !$student) {
            return [
                'success' => false,
                'message' => 'Exam or student not found'
            ];
        }

        $school = School::find($exam->school_id);
        $performance = ExamResult::getStudentExamTotal($studentId, $examId);
        $rankings = ExamResult::getClassRankings($examId, $exam->class_id);

        // Find student's rank
        $studentRank = null;
        $totalStudents = count($rankings);
        foreach ($rankings as $ranking) {
            if ($ranking['student_id'] == $studentId) {
                $studentRank = $ranking['rank'];
                break;
            }
        }

        // Get subject-wise results
        $subjectResults = ExamResult::where('exam_id', '=', $examId)
                                  ->where('student_id', '=', $studentId)
                                  ->get();

        $subjects = [];
        foreach ($subjectResults as $resultData) {
            $result = new ExamResult($this->db);
            $result = $result->newFromBuilder($resultData);
            
            $subject = Subject::find($result->subject_id);
            
            $subjects[] = [
                'name' => $subject ? $subject->name : 'Unknown Subject',
                'code' => $subject ? $subject->code : 'N/A',
                'marks_obtained' => $result->marks_obtained,
                'max_marks' => $result->max_marks,
                'percentage' => $result->getPercentage(),
                'grade' => $result->grade,
                'grade_points' => $result->getGradePoints(),
                'status' => $result->isPassed() ? 'Pass' : 'Fail'
            ];
        }

        // Calculate GPA
        $totalGradePoints = array_sum(array_column($subjects, 'grade_points'));
        $gpa = count($subjects) > 0 ? $totalGradePoints / count($subjects) : 0;

        return [
            'success' => true,
            'marksheet' => [
                'school' => $school ? $school->toArray() : null,
                'exam' => $exam->toArray(),
                'student' => $student->toArray(),
                'subjects' => $subjects,
                'performance' => $performance,
                'rank' => $studentRank,
                'total_students' => $totalStudents,
                'gpa' => round($gpa, 2),
                'overall_status' => $performance['percentage'] >= (($exam->passing_marks / $exam->max_marks) * 100) ? 'PASS' : 'FAIL',
                'generated_at' => date('Y-m-d H:i:s')
            ]
        ];
    }

    /**
     * Generate class marksheet summary
     */
    public function generateClassMarksheet(int $examId): array
    {
        $exam = Exam::find($examId);

        if (!$exam) {
            return [
                'success' => false,
                'message' => 'Exam not found'
            ];
        }

        $school = School::find($exam->school_id);
        $rankings = ExamResult::getClassRankings($examId, $exam->class_id);
        
        // Get all students in the class
        $students = Student::where('class_id', '=', $exam->class_id)
                          ->where('school_id', '=', $exam->school_id)
                          ->where('status', '=', 'active')
                          ->get();

        $classMarksheet = [];
        foreach ($students as $studentData) {
            $student = new Student($this->db);
            $student = $student->newFromBuilder($studentData);
            
            $performance = ExamResult::getStudentExamTotal($student->id, $examId);
            
            // Find rank
            $rank = null;
            foreach ($rankings as $ranking) {
                if ($ranking['student_id'] == $student->id) {
                    $rank = $ranking['rank'];
                    break;
                }
            }

            $classMarksheet[] = [
                'student' => $student->toArray(),
                'performance' => $performance,
                'rank' => $rank,
                'status' => $performance['percentage'] >= (($exam->passing_marks / $exam->max_marks) * 100) ? 'PASS' : 'FAIL'
            ];
        }

        // Sort by rank
        usort($classMarksheet, function($a, $b) {
            return ($a['rank'] ?? 999) <=> ($b['rank'] ?? 999);
        });

        return [
            'success' => true,
            'class_marksheet' => [
                'school' => $school ? $school->toArray() : null,
                'exam' => $exam->toArray(),
                'students' => $classMarksheet,
                'statistics' => $exam->getStatistics(),
                'generated_at' => date('Y-m-d H:i:s')
            ]
        ];
    }

    /**
     * Generate subject-wise performance report
     */
    public function generateSubjectReport(int $examId, int $subjectId): array
    {
        $exam = Exam::find($examId);
        $subject = Subject::find($subjectId);

        if (!$exam || !$subject) {
            return [
                'success' => false,
                'message' => 'Exam or subject not found'
            ];
        }

        $school = School::find($exam->school_id);
        
        // Get all results for this subject
        $results = ExamResult::where('exam_id', '=', $examId)
                           ->where('subject_id', '=', $subjectId)
                           ->get();

        $subjectReport = [];
        $totalMarks = 0;
        $totalMaxMarks = 0;
        $passedCount = 0;

        foreach ($results as $resultData) {
            $result = new ExamResult($this->db);
            $result = $result->newFromBuilder($resultData);
            
            $student = Student::find($result->student_id);
            
            $totalMarks += $result->marks_obtained;
            $totalMaxMarks += $result->max_marks;
            
            if ($result->isPassed()) {
                $passedCount++;
            }

            $subjectReport[] = [
                'student' => $student ? $student->toArray() : null,
                'marks_obtained' => $result->marks_obtained,
                'max_marks' => $result->max_marks,
                'percentage' => $result->getPercentage(),
                'grade' => $result->grade,
                'status' => $result->isPassed() ? 'Pass' : 'Fail'
            ];
        }

        // Sort by marks obtained (descending)
        usort($subjectReport, function($a, $b) {
            return $b['marks_obtained'] <=> $a['marks_obtained'];
        });

        // Add ranks
        $currentRank = 1;
        for ($i = 0; $i < count($subjectReport); $i++) {
            if ($i > 0 && $subjectReport[$i]['marks_obtained'] < $subjectReport[$i-1]['marks_obtained']) {
                $currentRank = $i + 1;
            }
            $subjectReport[$i]['rank'] = $currentRank;
        }

        $statistics = [
            'total_students' => count($subjectReport),
            'passed_students' => $passedCount,
            'failed_students' => count($subjectReport) - $passedCount,
            'pass_percentage' => count($subjectReport) > 0 ? round(($passedCount / count($subjectReport)) * 100, 2) : 0,
            'average_percentage' => $totalMaxMarks > 0 ? round(($totalMarks / $totalMaxMarks) * 100, 2) : 0,
            'highest_marks' => count($subjectReport) > 0 ? max(array_column($subjectReport, 'marks_obtained')) : 0,
            'lowest_marks' => count($subjectReport) > 0 ? min(array_column($subjectReport, 'marks_obtained')) : 0
        ];

        return [
            'success' => true,
            'subject_report' => [
                'school' => $school ? $school->toArray() : null,
                'exam' => $exam->toArray(),
                'subject' => $subject->toArray(),
                'students' => $subjectReport,
                'statistics' => $statistics,
                'generated_at' => date('Y-m-d H:i:s')
            ]
        ];
    }

    /**
     * Generate HTML marksheet for PDF conversion
     */
    public function generateMarksheetHTML(array $marksheetData): string
    {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Marksheet - ' . htmlspecialchars($marksheetData['student']['first_name'] . ' ' . $marksheetData['student']['last_name']) . '</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                    background-color: #fff;
                }
                .marksheet {
                    max-width: 800px;
                    margin: 0 auto;
                    border: 2px solid #004aad;
                    padding: 20px;
                }
                .header {
                    text-align: center;
                    border-bottom: 2px solid #004aad;
                    padding-bottom: 20px;
                    margin-bottom: 20px;
                }
                .school-name {
                    font-size: 24px;
                    font-weight: bold;
                    color: #004aad;
                    margin-bottom: 5px;
                }
                .exam-title {
                    font-size: 18px;
                    color: #666;
                    margin-bottom: 10px;
                }
                .student-info {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 20px;
                }
                .student-details {
                    flex: 1;
                }
                .student-photo {
                    width: 100px;
                    height: 120px;
                    border: 1px solid #ccc;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background-color: #f8f9fa;
                }
                .marks-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 20px;
                }
                .marks-table th,
                .marks-table td {
                    border: 1px solid #ddd;
                    padding: 8px;
                    text-align: center;
                }
                .marks-table th {
                    background-color: #004aad;
                    color: white;
                    font-weight: bold;
                }
                .marks-table tr:nth-child(even) {
                    background-color: #f8f9fa;
                }
                .summary {
                    display: flex;
                    justify-content: space-between;
                    margin-top: 20px;
                }
                .summary-box {
                    border: 1px solid #ddd;
                    padding: 15px;
                    text-align: center;
                    flex: 1;
                    margin: 0 5px;
                }
                .grade-' . strtolower($marksheetData['performance']['overall_grade']) . ' {
                    background-color: ' . $this->getGradeColor($marksheetData['performance']['overall_grade']) . ';
                    color: white;
                }
                .status-pass {
                    color: #28a745;
                    font-weight: bold;
                }
                .status-fail {
                    color: #dc3545;
                    font-weight: bold;
                }
                .footer {
                    margin-top: 30px;
                    text-align: center;
                    font-size: 12px;
                    color: #666;
                }
                .signature-section {
                    display: flex;
                    justify-content: space-between;
                    margin-top: 40px;
                }
                .signature-box {
                    text-align: center;
                    width: 200px;
                }
                .signature-line {
                    border-top: 1px solid #000;
                    margin-top: 50px;
                    padding-top: 5px;
                }
            </style>
        </head>
        <body>
            <div class="marksheet">
                <div class="header">
                    <div class="school-name">' . htmlspecialchars($marksheetData['school']['name'] ?? 'School Name') . '</div>
                    <div class="exam-title">MARKSHEET - ' . htmlspecialchars($marksheetData['exam']['name']) . '</div>
                    <div>Academic Session: ' . date('Y', strtotime($marksheetData['exam']['start_date'])) . '</div>
                </div>

                <div class="student-info">
                    <div class="student-details">
                        <table style="width: 100%;">
                            <tr>
                                <td><strong>Student Name:</strong></td>
                                <td>' . htmlspecialchars($marksheetData['student']['first_name'] . ' ' . $marksheetData['student']['last_name']) . '</td>
                            </tr>
                            <tr>
                                <td><strong>Admission No:</strong></td>
                                <td>' . htmlspecialchars($marksheetData['student']['admission_number']) . '</td>
                            </tr>
                            <tr>
                                <td><strong>Roll Number:</strong></td>
                                <td>' . htmlspecialchars($marksheetData['student']['roll_number'] ?? 'N/A') . '</td>
                            </tr>
                            <tr>
                                <td><strong>Class:</strong></td>
                                <td>Class ' . htmlspecialchars($marksheetData['student']['class_id']) . '</td>
                            </tr>
                            <tr>
                                <td><strong>Date of Birth:</strong></td>
                                <td>' . date('d-m-Y', strtotime($marksheetData['student']['date_of_birth'])) . '</td>
                            </tr>
                        </table>
                    </div>
                    <div class="student-photo">
                        ' . ($marksheetData['student']['photo_path'] ? 
                            '<img src="' . htmlspecialchars($marksheetData['student']['photo_path']) . '" style="max-width: 100%; max-height: 100%;" alt="Student Photo">' : 
                            'No Photo') . '
                    </div>
                </div>

                <table class="marks-table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Max Marks</th>
                            <th>Marks Obtained</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>';

        foreach ($marksheetData['subjects'] as $subject) {
            $html .= '
                        <tr>
                            <td style="text-align: left;"><strong>' . htmlspecialchars($subject['name']) . '</strong></td>
                            <td>' . $subject['max_marks'] . '</td>
                            <td>' . $subject['marks_obtained'] . '</td>
                            <td>' . number_format($subject['percentage'], 1) . '%</td>
                            <td class="grade-' . strtolower($subject['grade']) . '">' . $subject['grade'] . '</td>
                            <td class="status-' . strtolower($subject['status']) . '">' . $subject['status'] . '</td>
                        </tr>';
        }

        $html .= '
                        <tr style="background-color: #e9ecef; font-weight: bold;">
                            <td style="text-align: left;">TOTAL</td>
                            <td>' . $marksheetData['performance']['total_max'] . '</td>
                            <td>' . $marksheetData['performance']['total_obtained'] . '</td>
                            <td>' . number_format($marksheetData['performance']['percentage'], 1) . '%</td>
                            <td class="grade-' . strtolower($marksheetData['performance']['overall_grade']) . '">' . $marksheetData['performance']['overall_grade'] . '</td>
                            <td class="status-' . strtolower($marksheetData['overall_status']) . '">' . $marksheetData['overall_status'] . '</td>
                        </tr>
                    </tbody>
                </table>

                <div class="summary">
                    <div class="summary-box">
                        <strong>Class Rank</strong><br>
                        <span style="font-size: 24px; color: #004aad;">' . ($marksheetData['rank'] ?? 'N/A') . '</span><br>
                        out of ' . $marksheetData['total_students'] . ' students
                    </div>
                    <div class="summary-box">
                        <strong>Overall Grade</strong><br>
                        <span style="font-size: 24px;" class="grade-' . strtolower($marksheetData['performance']['overall_grade']) . '">' . $marksheetData['performance']['overall_grade'] . '</span><br>
                        GPA: ' . $marksheetData['gpa'] . '/4.0
                    </div>
                    <div class="summary-box">
                        <strong>Result</strong><br>
                        <span style="font-size: 24px;" class="status-' . strtolower($marksheetData['overall_status']) . '">' . $marksheetData['overall_status'] . '</span><br>
                        ' . number_format($marksheetData['performance']['percentage'], 1) . '% Overall
                    </div>
                </div>

                <div class="signature-section">
                    <div class="signature-box">
                        <div class="signature-line">Class Teacher</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line">Principal</div>
                    </div>
                </div>

                <div class="footer">
                    <p>Generated on: ' . date('d-m-Y H:i:s', strtotime($marksheetData['generated_at'])) . '</p>
                    <p>This is a computer-generated marksheet and does not require a signature.</p>
                </div>
            </div>
        </body>
        </html>';

        return $html;
    }

    /**
     * Generate class performance report HTML
     */
    public function generateClassReportHTML(array $classData): string
    {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Class Performance Report</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                    background-color: #fff;
                }
                .report {
                    max-width: 1000px;
                    margin: 0 auto;
                }
                .header {
                    text-align: center;
                    border-bottom: 2px solid #004aad;
                    padding-bottom: 20px;
                    margin-bottom: 20px;
                }
                .school-name {
                    font-size: 24px;
                    font-weight: bold;
                    color: #004aad;
                    margin-bottom: 5px;
                }
                .report-title {
                    font-size: 18px;
                    color: #666;
                    margin-bottom: 10px;
                }
                .statistics {
                    display: flex;
                    justify-content: space-around;
                    margin-bottom: 30px;
                }
                .stat-box {
                    text-align: center;
                    padding: 15px;
                    border: 1px solid #ddd;
                    border-radius: 5px;
                    background-color: #f8f9fa;
                }
                .stat-number {
                    font-size: 24px;
                    font-weight: bold;
                    color: #004aad;
                }
                .results-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 20px;
                }
                .results-table th,
                .results-table td {
                    border: 1px solid #ddd;
                    padding: 8px;
                    text-align: center;
                }
                .results-table th {
                    background-color: #004aad;
                    color: white;
                    font-weight: bold;
                }
                .results-table tr:nth-child(even) {
                    background-color: #f8f9fa;
                }
                .rank-1 { background-color: #ffd700 !important; }
                .rank-2 { background-color: #c0c0c0 !important; }
                .rank-3 { background-color: #cd7f32 !important; }
                .status-pass { color: #28a745; font-weight: bold; }
                .status-fail { color: #dc3545; font-weight: bold; }
                .footer {
                    margin-top: 30px;
                    text-align: center;
                    font-size: 12px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <div class="report">
                <div class="header">
                    <div class="school-name">' . htmlspecialchars($classData['school']['name'] ?? 'School Name') . '</div>
                    <div class="report-title">CLASS PERFORMANCE REPORT - ' . htmlspecialchars($classData['exam']['name']) . '</div>
                    <div>Academic Session: ' . date('Y', strtotime($classData['exam']['start_date'])) . '</div>
                </div>

                <div class="statistics">
                    <div class="stat-box">
                        <div class="stat-number">' . $classData['statistics']['total_students'] . '</div>
                        <div>Total Students</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number">' . $classData['statistics']['appeared_students'] . '</div>
                        <div>Appeared</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number">' . $classData['statistics']['passed_students'] . '</div>
                        <div>Passed</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number">' . $classData['statistics']['pass_percentage'] . '%</div>
                        <div>Pass Rate</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number">' . $classData['statistics']['average_percentage'] . '%</div>
                        <div>Class Average</div>
                    </div>
                </div>

                <table class="results-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Roll No.</th>
                            <th>Student Name</th>
                            <th>Total Marks</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>';

        foreach ($classData['students'] as $student) {
            $rankClass = '';
            if ($student['rank'] <= 3) {
                $rankClass = 'rank-' . $student['rank'];
            }
            
            $html .= '
                        <tr class="' . $rankClass . '">
                            <td><strong>' . ($student['rank'] ?? 'N/A') . '</strong></td>
                            <td>' . htmlspecialchars($student['student']['roll_number'] ?? 'N/A') . '</td>
                            <td style="text-align: left;">' . htmlspecialchars($student['student']['first_name'] . ' ' . $student['student']['last_name']) . '</td>
                            <td>' . $student['performance']['total_obtained'] . '/' . $student['performance']['total_max'] . '</td>
                            <td>' . number_format($student['performance']['percentage'], 1) . '%</td>
                            <td>' . $student['performance']['overall_grade'] . '</td>
                            <td class="status-' . strtolower($student['status']) . '">' . $student['status'] . '</td>
                        </tr>';
        }

        $html .= '
                    </tbody>
                </table>

                <div class="footer">
                    <p>Generated on: ' . date('d-m-Y H:i:s', strtotime($classData['generated_at'])) . '</p>
                    <p>This is a computer-generated report.</p>
                </div>
            </div>
        </body>
        </html>';

        return $html;
    }

    /**
     * Get color for grade
     */
    private function getGradeColor(string $grade): string
    {
        $colors = [
            'A+' => '#28a745',
            'A' => '#20c997',
            'B+' => '#007bff',
            'B' => '#6f42c1',
            'C+' => '#fd7e14',
            'C' => '#ffc107',
            'D' => '#6c757d',
            'F' => '#dc3545'
        ];

        return $colors[$grade] ?? '#6c757d';
    }

    /**
     * Export results to CSV
     */
    public function exportResultsToCSV(int $examId): array
    {
        $exam = Exam::find($examId);

        if (!$exam) {
            return [
                'success' => false,
                'message' => 'Exam not found'
            ];
        }

        $rankings = ExamResult::getClassRankings($examId, $exam->class_id);
        $subjects = Subject::where('class_id', '=', $exam->class_id)
                          ->where('school_id', '=', $exam->school_id)
                          ->get();

        // Prepare CSV data
        $csvData = [];
        
        // Header row
        $header = ['Rank', 'Roll No.', 'Admission No.', 'Student Name'];
        foreach ($subjects as $subjectData) {
            $subject = new Subject($this->db);
            $subject = $subject->newFromBuilder($subjectData);
            $header[] = $subject->name . ' (Marks)';
            $header[] = $subject->name . ' (Grade)';
        }
        $header = array_merge($header, ['Total Marks', 'Percentage', 'Overall Grade', 'Status']);
        $csvData[] = $header;

        // Data rows
        foreach ($rankings as $ranking) {
            $student = Student::find($ranking['student_id']);
            if (!$student) continue;

            $row = [
                $ranking['rank'],
                $student->roll_number ?? 'N/A',
                $student->admission_number,
                $student->first_name . ' ' . $student->last_name
            ];

            // Subject marks and grades
            foreach ($subjects as $subjectData) {
                $subject = new Subject($this->db);
                $subject = $subject->newFromBuilder($subjectData);
                
                $result = ExamResult::where('exam_id', '=', $examId)
                                  ->where('student_id', '=', $student->id)
                                  ->where('subject_id', '=', $subject->id)
                                  ->first();

                if ($result) {
                    $examResult = new ExamResult($this->db);
                    $examResult = $examResult->newFromBuilder($result);
                    $row[] = $examResult->marks_obtained . '/' . $examResult->max_marks;
                    $row[] = $examResult->grade;
                } else {
                    $row[] = 'N/A';
                    $row[] = 'N/A';
                }
            }

            $performance = ExamResult::getStudentExamTotal($student->id, $examId);
            $row[] = $performance['total_obtained'] . '/' . $performance['total_max'];
            $row[] = number_format($performance['percentage'], 1) . '%';
            $row[] = $performance['overall_grade'];
            $row[] = $performance['percentage'] >= (($exam->passing_marks / $exam->max_marks) * 100) ? 'PASS' : 'FAIL';

            $csvData[] = $row;
        }

        return [
            'success' => true,
            'csv_data' => $csvData,
            'filename' => 'exam_results_' . $exam->id . '_' . date('Y-m-d') . '.csv'
        ];
    }
}