<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Auth;
use App\Core\FileUpload;
use App\Core\ValidationException;
use App\Models\Student;
use App\Models\User;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Core\Database;
use PDO;
use Exception;

/**
 * Student Controller
 * Handles student management operations including CRUD, file uploads, and search
 */
class StudentController extends Controller
{
    private Auth $auth;
    private FileUpload $fileUpload;

    public function __construct()
    {
        parent::__construct();
        $this->auth = $this->container->get(Auth::class);
        $this->fileUpload = new FileUpload();
    }

    /**
     * Display list of students with advanced search and filtering
     */
    public function index(): void
    {
        $this->requireAuth();
        
        $user = $this->auth->user();
        $schoolId = $user->school_id;
        
        // Get pagination and filter parameters
        $page = (int) $this->request->get('page', 1);
        $perPage = (int) $this->request->get('per_page', 20);
        $search = $this->request->get('search', '');
        $classId = $this->request->get('class_id', '');
        $sectionId = $this->request->get('section_id', '');
        $status = $this->request->get('status', '');
        $gender = $this->request->get('gender', '');
        $admissionYear = $this->request->get('admission_year', '');
        $sortBy = $this->request->get('sort_by', 'first_name');
        $sortOrder = $this->request->get('sort_order', 'ASC');
        
        // Prepare filters array
        $filters = [
            'school_id' => $schoolId,
            'search' => $search,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'status' => $status,
            'gender' => $gender,
            'admission_year' => $admissionYear,
            'sort_by' => $sortBy,
            'sort_order' => $sortOrder
        ];
        
        // Get paginated results using new search method
        $students = Student::searchWithPagination($filters, $perPage, $page);
        
        // Get classes and sections for filter dropdowns
        $classes = SchoolClass::forSchool($schoolId)->orderBy('name', 'ASC')->get();
        $sections = Section::forSchool($schoolId)->orderBy('name', 'ASC')->get();
        
        // Get admission years for filter
        $admissionYears = $this->getAdmissionYears($schoolId);
        
        // Get statistics
        $statistics = Student::getStatistics($schoolId);
        
        $this->view('students/index', [
            'title' => 'Student Management',
            'students' => $students,
            'classes' => $classes,
            'sections' => $sections,
            'admission_years' => $admissionYears,
            'statistics' => $statistics,
            'filters' => array_filter($filters, function($value) {
                return $value !== '' && $value !== null;
            }),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $students['total'],
                'last_page' => $students['last_page'],
                'from' => $students['from'],
                'to' => $students['to']
            ]
        ]);
    }

    /**
     * Show student details
     */
    public function show(int $id): void
    {
        $this->requireAuth();
        
        $student = $this->findStudentOrFail($id);
        
        $this->view('students/show', [
            'title' => $student->getFullName(),
            'student' => $student,
            'stats' => $student->getStats(),
            'user' => $student->user(),
            'class' => $student->class(),
            'school' => $student->school()
        ]);
    }

    /**
     * Show student creation form
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        $user = $this->auth->user();
        $schoolId = $user->school_id;
        
        // Get classes for dropdown
        $classes = SchoolClass::forSchool($schoolId)->orderBy('name', 'ASC')->get();
        
        $this->view('students/create', [
            'title' => 'Add New Student',
            'classes' => $classes,
            'csrf_token' => $this->session->getCsrfToken()
        ]);
    }

    /**
     * Store new student
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            // Validate CSRF token
            if (!$this->session->verifyCsrfToken($this->request->post('csrf_token', ''))) {
                throw new Exception('Invalid security token. Please try again.');
            }
            
            $user = $this->auth->user();
            $schoolId = $user->school_id;
            
            $data = $this->request->all();
            $data['school_id'] = $schoolId;
            
            // Generate admission number if not provided
            if (empty($data['admission_number'])) {
                $data['admission_number'] = Student::generateAdmissionNumber($schoolId);
            }
            
            // Validate student data
            $student = new Student();
            $errors = $student->validate();
            
            if (!empty($errors)) {
                $this->session->flash('errors', $errors);
                $this->session->flash('old_input', $this->request->except(['password', 'csrf_token']));
                $this->redirect('/students/create');
                return;
            }
            
            // Handle photo upload
            if ($this->request->hasFile('photo')) {
                try {
                    $photoResult = $this->fileUpload->upload(
                        $this->request->file('photo'),
                        'students/photos',
                        [
                            'allowed_types' => ['jpg', 'jpeg', 'png'],
                            'max_size' => 2 * 1024 * 1024, // 2MB
                            'resize' => ['width' => 300, 'height' => 400, 'quality' => 85]
                        ]
                    );
                    $data['photo_path'] = $photoResult['path'];
                } catch (Exception $e) {
                    $this->session->flash('error', 'Photo upload failed: ' . $e->getMessage());
                    $this->redirect('/students/create');
                    return;
                }
            }
            
            // Create student record
            $student = Student::create($data);
            
            // Create user account if requested
            if (!empty($data['create_user_account']) && $data['create_user_account'] === '1') {
                $this->createStudentUserAccount($student, $data);
            }
            
            // Handle document uploads
            if ($this->request->hasFile('documents')) {
                $this->handleDocumentUploads($student, $this->request->file('documents'));
            }
            
            $this->session->flash('success', 'Student added successfully.');
            $this->redirect('/students/' . $student->id);
            
        } catch (ValidationException $e) {
            $this->session->flash('errors', [$e->getMessage()]);
            $this->session->flash('old_input', $this->request->except(['password', 'csrf_token']));
            $this->redirect('/students/create');
        } catch (Exception $e) {
            $this->session->flash('error', 'Failed to add student: ' . $e->getMessage());
            $this->redirect('/students/create');
        }
    }

    /**
     * Show student edit form
     */
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        $student = $this->findStudentOrFail($id);
        
        $user = $this->auth->user();
        $schoolId = $user->school_id;
        
        // Get classes for dropdown
        $classes = SchoolClass::forSchool($schoolId)->orderBy('name', 'ASC')->get();
        
        $this->view('students/edit', [
            'title' => 'Edit ' . $student->getFullName(),
            'student' => $student,
            'classes' => $classes,
            'csrf_token' => $this->session->getCsrfToken()
        ]);
    }

    /**
     * Update student
     */
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            // Validate CSRF token
            if (!$this->session->verifyCsrfToken($this->request->post('csrf_token', ''))) {
                throw new Exception('Invalid security token. Please try again.');
            }
            
            $student = $this->findStudentOrFail($id);
            $data = $this->request->except(['csrf_token', 'photo', 'documents']);
            
            // Validate student data
            $errors = $student->validate();
            
            if (!empty($errors)) {
                $this->session->flash('errors', $errors);
                $this->redirect('/students/' . $id . '/edit');
                return;
            }
            
            // Handle photo upload
            if ($this->request->hasFile('photo')) {
                try {
                    $photoResult = $this->fileUpload->upload(
                        $this->request->file('photo'),
                        'students/photos',
                        [
                            'allowed_types' => ['jpg', 'jpeg', 'png'],
                            'max_size' => 2 * 1024 * 1024, // 2MB
                            'resize' => ['width' => 300, 'height' => 400, 'quality' => 85]
                        ]
                    );
                    
                    // Delete old photo
                    if ($student->photo_path) {
                        $this->fileUpload->delete($student->photo_path);
                    }
                    
                    $data['photo_path'] = $photoResult['path'];
                } catch (Exception $e) {
                    $this->session->flash('error', 'Photo upload failed: ' . $e->getMessage());
                    $this->redirect('/students/' . $id . '/edit');
                    return;
                }
            }
            
            // Update student
            $student->fill($data);
            $student->save();
            
            // Handle document uploads
            if ($this->request->hasFile('documents')) {
                $this->handleDocumentUploads($student, $this->request->file('documents'));
            }
            
            $this->session->flash('success', 'Student updated successfully.');
            $this->redirect('/students/' . $student->id);
            
        } catch (Exception $e) {
            $this->session->flash('error', 'Failed to update student: ' . $e->getMessage());
            $this->redirect('/students/' . $id . '/edit');
        }
    }

    /**
     * Delete student
     */
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            $student = $this->findStudentOrFail($id);
            
            // Delete associated files
            if ($student->photo_path) {
                $this->fileUpload->delete($student->photo_path);
            }
            
            // Delete user account if exists
            $user = $student->user();
            if ($user) {
                $user->delete();
            }
            
            // Delete student record
            $student->delete();
            
            $this->session->flash('success', 'Student deleted successfully.');
            $this->redirect('/students');
            
        } catch (Exception $e) {
            $this->session->flash('error', 'Failed to delete student: ' . $e->getMessage());
            $this->redirect('/students');
        }
    }

    /**
     * Promote student to next class
     */
    public function promote(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            $student = $this->findStudentOrFail($id);
            
            $newClassId = (int) $this->request->post('class_id');
            $newSectionId = $this->request->post('section_id') ? (int) $this->request->post('section_id') : null;
            
            if (!$newClassId) {
                throw new Exception('New class is required for promotion');
            }
            
            // Get next roll number
            $rollNumber = Student::getNextRollNumber($newClassId, $newSectionId);
            
            // Promote student
            $student->promote($newClassId, $newSectionId);
            $student->roll_number = $rollNumber;
            $student->save();
            
            $this->json([
                'success' => true,
                'message' => 'Student promoted successfully'
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Failed to promote student: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Transfer student to another school
     */
    public function transfer(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            $student = $this->findStudentOrFail($id);
            
            $newSchoolId = (int) $this->request->post('school_id');
            $reason = $this->request->post('reason', '');
            
            if (!$newSchoolId) {
                throw new Exception('Destination school is required for transfer');
            }
            
            // Transfer student
            $student->transfer($newSchoolId, $reason);
            
            $this->json([
                'success' => true,
                'message' => 'Student transferred successfully'
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Failed to transfer student: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Archive student record
     */
    public function archive(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            $student = $this->findStudentOrFail($id);
            
            // Archive student
            $student->archive();
            
            $this->json([
                'success' => true,
                'message' => 'Student archived successfully'
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Failed to archive student: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Search students (AJAX)
     */
    public function search(): void
    {
        $this->requireAuth();
        
        try {
            $user = $this->auth->user();
            $schoolId = $user->school_id;
            $term = $this->request->get('term', '');
            
            if (strlen($term) < 2) {
                $this->json(['students' => []]);
                return;
            }
            
            $students = Student::search($term, $schoolId);
            
            $results = array_map(function($student) {
                return [
                    'id' => $student->id,
                    'name' => $student->getFullName(),
                    'admission_number' => $student->admission_number,
                    'class' => $student->class() ? $student->class()->name : 'Not Assigned',
                    'photo_url' => $student->getPhotoUrl()
                ];
            }, $students);
            
            $this->json(['students' => $results]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Search failed: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get student data (AJAX)
     */
    public function getData(int $id): void
    {
        $this->requireAuth();
        
        try {
            $student = $this->findStudentOrFail($id);
            
            $this->json([
                'success' => true,
                'student' => [
                    'id' => $student->id,
                    'admission_number' => $student->admission_number,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'full_name' => $student->getFullName(),
                    'date_of_birth' => $student->date_of_birth,
                    'gender' => $student->gender,
                    'class_id' => $student->class_id,
                    'section_id' => $student->section_id,
                    'roll_number' => $student->roll_number,
                    'guardian_name' => $student->guardian_name,
                    'guardian_phone' => $student->guardian_phone,
                    'guardian_email' => $student->guardian_email,
                    'address' => $student->address,
                    'status' => $student->status,
                    'photo_url' => $student->getPhotoUrl(),
                    'age' => $student->getAge(),
                    'class_name' => $student->class() ? $student->class()->name : null,
                    'stats' => $student->getStats()
                ]
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Failed to get student data: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Bulk promote students
     */
    public function bulkPromote(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            $studentIds = $this->request->post('student_ids', []);
            $newClassId = (int) $this->request->post('class_id');
            $newSectionId = $this->request->post('section_id') ? (int) $this->request->post('section_id') : null;
            
            if (empty($studentIds) || !$newClassId) {
                throw new Exception('Student IDs and new class are required');
            }
            
            $results = Student::bulkPromote($studentIds, $newClassId, $newSectionId);
            
            $this->json([
                'success' => true,
                'message' => count($results['success']) . ' students promoted successfully',
                'results' => $results
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Bulk promotion failed: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Bulk transfer students
     */
    public function bulkTransfer(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            $studentIds = $this->request->post('student_ids', []);
            $newSchoolId = (int) $this->request->post('school_id');
            $reason = $this->request->post('reason', '');
            
            if (empty($studentIds) || !$newSchoolId) {
                throw new Exception('Student IDs and destination school are required');
            }
            
            $results = Student::bulkTransfer($studentIds, $newSchoolId, $reason);
            
            $this->json([
                'success' => true,
                'message' => count($results['success']) . ' students transferred successfully',
                'results' => $results
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Bulk transfer failed: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Bulk archive students
     */
    public function bulkArchive(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        
        try {
            $studentIds = $this->request->post('student_ids', []);
            
            if (empty($studentIds)) {
                throw new Exception('Student IDs are required');
            }
            
            $results = Student::bulkArchive($studentIds);
            
            $this->json([
                'success' => true,
                'message' => count($results['success']) . ' students archived successfully',
                'results' => $results
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Bulk archive failed: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Export students data
     */
    public function export(): void
    {
        $this->requireAuth();
        
        try {
            $user = $this->auth->user();
            $format = $this->request->get('format', 'csv');
            
            // Get filters from request
            $filters = [
                'school_id' => $user->school_id,
                'search' => $this->request->get('search', ''),
                'class_id' => $this->request->get('class_id', ''),
                'section_id' => $this->request->get('section_id', ''),
                'status' => $this->request->get('status', ''),
                'gender' => $this->request->get('gender', ''),
                'admission_year' => $this->request->get('admission_year', '')
            ];
            
            $data = Student::exportData($filters, $format);
            
            if ($format === 'csv') {
                $this->exportToCsv($data, 'students_' . date('Y-m-d_H-i-s') . '.csv');
            } elseif ($format === 'excel') {
                $this->exportToExcel($data, 'students_' . date('Y-m-d_H-i-s') . '.xlsx');
            } else {
                $this->json($data);
            }
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get sections by class (AJAX)
     */
    public function getSectionsByClass(int $classId): void
    {
        $this->requireAuth();
        
        try {
            $user = $this->auth->user();
            $sections = Section::where('class_id', '=', $classId)
                              ->where('school_id', '=', $user->school_id)
                              ->orderBy('name', 'ASC')
                              ->get();
            
            $this->json([
                'success' => true,
                'sections' => array_map(function($section) {
                    return [
                        'id' => $section->id,
                        'name' => $section->name
                    ];
                }, $sections)
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Failed to get sections: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get student statistics (AJAX)
     */
    public function getStatistics(): void
    {
        $this->requireAuth();
        
        try {
            $user = $this->auth->user();
            $statistics = Student::getStatistics($user->school_id);
            
            $this->json([
                'success' => true,
                'statistics' => $statistics
            ]);
            
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Failed to get statistics: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Find student or fail with 404
     */
    private function findStudentOrFail(int $id): Student
    {
        $user = $this->auth->user();
        $student = Student::forSchool($user->school_id)->where('id', '=', $id)->first();
        
        if (!$student) {
            $this->session->flash('error', 'Student not found.');
            $this->redirect('/students');
            exit;
        }
        
        return $student;
    }

    /**
     * Create user account for student
     */
    private function createStudentUserAccount(Student $student, array $data): void
    {
        $username = strtolower($student->first_name . '.' . $student->last_name . '.' . $student->id);
        $email = $data['student_email'] ?? $student->guardian_email;
        $password = $data['student_password'] ?? 'student123';
        
        $user = new User();
        $user->fill([
            'username' => $username,
            'email' => $email,
            'role' => 'student',
            'school_id' => $student->school_id,
            'is_active' => true
        ]);
        $user->setPassword($password);
        $user->save();
        
        // Link user to student
        $student->user_id = $user->id;
        $student->save();
    }

    /**
     * Handle document uploads
     */
    private function handleDocumentUploads(Student $student, $documents): void
    {
        if (!is_array($documents)) {
            $documents = [$documents];
        }
        
        foreach ($documents as $document) {
            if (isset($document['tmp_name']) && $document['error'] === UPLOAD_ERR_OK) {
                try {
                    $this->fileUpload->upload(
                        $document,
                        $student->getDocumentsPath(),
                        [
                            'allowed_types' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
                            'max_size' => 5 * 1024 * 1024 // 5MB
                        ]
                    );
                } catch (Exception $e) {
                    // Log error but don't fail the entire operation
                    error_log('Document upload failed: ' . $e->getMessage());
                }
            }
        }
    }

    /**
     * Get admission years for filter dropdown
     */
    private function getAdmissionYears(int $schoolId): array
    {
        $currentYear = (int) date('Y');
        $years = [];
        
        // Get years from existing student records
        $query = "SELECT DISTINCT YEAR(admission_date) as year FROM students WHERE school_id = ? ORDER BY year DESC";
        $stmt = $this->container->get(Database::class)->prepare($query);
        $stmt->execute([$schoolId]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['year']) {
                $years[] = (int) $row['year'];
            }
        }
        
        // Add current year if not present
        if (!in_array($currentYear, $years)) {
            $years[] = $currentYear;
        }
        
        // Sort in descending order
        rsort($years);
        
        return $years;
    }

    /**
     * Export data to CSV
     */
    private function exportToCsv(array $data, string $filename): void
    {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Write headers
        if (!empty($data)) {
            fputcsv($output, array_keys($data[0]));
            
            // Write data rows
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        exit;
    }

    /**
     * Export data to Excel (basic CSV with .xlsx extension)
     */
    private function exportToExcel(array $data, string $filename): void
    {
        // For now, export as CSV with Excel MIME type
        // In a full implementation, you would use a library like PhpSpreadsheet
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Write headers
        if (!empty($data)) {
            fputcsv($output, array_keys($data[0]));
            
            // Write data rows
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        fclose($output);
        exit;
    }
}