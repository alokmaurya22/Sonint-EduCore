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
     * Display list of students
     */
    public function index(): void
    {
        $this->requireAuth();
        
        $user = $this->auth->user();
        $schoolId = $user->school_id;
        
        // Get pagination parameters
        $page = (int) $this->request->get('page', 1);
        $perPage = (int) $this->request->get('per_page', 20);
        $search = $this->request->get('search', '');
        $classId = $this->request->get('class_id', '');
        $status = $this->request->get('status', 'active');
        
        // Build query
        $query = Student::forSchool($schoolId);
        
        // Apply filters
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'LIKE', "%{$search}%")
                  ->orWhere('last_name', 'LIKE', "%{$search}%")
                  ->orWhere('admission_number', 'LIKE', "%{$search}%");
            });
        }
        
        if ($classId) {
            $query->where('class_id', '=', $classId);
        }
        
        if ($status) {
            $query->where('status', '=', $status);
        }
        
        // Get paginated results
        $students = $query->orderBy('first_name', 'ASC')
                         ->paginate($perPage, $page);
        
        // Get classes for filter dropdown
        $classes = SchoolClass::forSchool($schoolId)->orderBy('name', 'ASC')->get();
        
        $this->view('students/index', [
            'title' => 'Student Management',
            'students' => $students,
            'classes' => $classes,
            'filters' => [
                'search' => $search,
                'class_id' => $classId,
                'status' => $status
            ],
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $students['total'],
                'last_page' => $students['last_page']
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
}