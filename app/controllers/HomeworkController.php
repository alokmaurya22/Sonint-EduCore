<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Homework;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\FileUploadService;

/**
 * Homework Controller
 * Handles homework assignment creation, upload, and viewing
 */
class HomeworkController extends Controller
{
    /**
     * Display homework dashboard
     */
    public function index(): void
    {
        $this->requireAuth();
        $user = $this->getAuthUser();
        $schoolId = $user->school_id;
        
        // Get filters from request
        $filters = [
            'school_id' => $schoolId,
            'search' => $_GET['search'] ?? '',
            'class_id' => $_GET['class_id'] ?? '',
            'subject_id' => $_GET['subject_id'] ?? '',
            'teacher_id' => $user->role === 'teacher' ? $user->id : ($_GET['teacher_id'] ?? ''),
            'due_date_from' => $_GET['due_date_from'] ?? '',
            'due_date_to' => $_GET['due_date_to'] ?? '',
            'overdue' => isset($_GET['overdue']) ? (bool) $_GET['overdue'] : false,
            'sort_by' => $_GET['sort_by'] ?? 'due_date',
            'sort_order' => $_GET['sort_order'] ?? 'DESC'
        ];
        
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        
        // Get homework with pagination
        $homeworkData = Homework::searchWithPagination($filters, $perPage, $page);
        
        // Get statistics
        $stats = Homework::getStatistics($schoolId);
        
        // Get filter options
        $classes = SchoolClass::forSchool($schoolId)->where('is_active', true)->get();
        $subjects = Subject::forSchool($schoolId)->where('is_active', true)->get();
        
        $this->render('homework/dashboard', [
            'homework' => $homeworkData['data'],
            'pagination' => $homeworkData,
            'stats' => $stats,
            'classes' => $classes,
            'subjects' => $subjects,
            'filters' => $filters,
            'user' => $user
        ]);
    }

    /**
     * Show homework creation form
     */
    public function create(): void
    {
        $this->requireAuth(['teacher', 'admin']);
        $user = $this->getAuthUser();
        $schoolId = $user->school_id;
        
        // Get classes and subjects for dropdowns
        $classes = SchoolClass::forSchool($schoolId)->where('is_active', true)->get();
        $subjects = Subject::forSchool($schoolId)->where('is_active', true)->get();
        
        $this->render('homework/create', [
            'classes' => $classes,
            'subjects' => $subjects,
            'user' => $user
        ]);
    }

    /**
     * Store new homework assignment
     */
    public function store(): void
    {
        $this->requireAuth(['teacher', 'admin']);
        $user = $this->getAuthUser();
        
        try {
            // Validate input
            $data = [
                'title' => trim($_POST['title'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'class_id' => (int) ($_POST['class_id'] ?? 0),
                'subject_id' => (int) ($_POST['subject_id'] ?? 0),
                'due_date' => $_POST['due_date'] ?? '',
                'teacher_id' => $user->id,
                'school_id' => $user->school_id
            ];
            
            // Create homework instance for validation
            $homework = new Homework();
            $homework->fill($data);
            
            $errors = $homework->validate();
            
            if (!empty($errors)) {
                $this->setFlashMessage('error', 'Please fix the following errors: ' . implode(', ', $errors));
                $this->redirect('/homework/create');
                return;
            }
            
            // Handle file upload if present
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = $this->handleFileUpload($_FILES['attachment'], $user->school_id);
                
                if ($uploadResult['success']) {
                    $data['attachment_path'] = $uploadResult['path'];
                } else {
                    $this->setFlashMessage('error', 'File upload failed: ' . implode(', ', $uploadResult['errors']));
                    $this->redirect('/homework/create');
                    return;
                }
            }
            
            // Save homework
            $homework = Homework::create($data);
            
            $this->setFlashMessage('success', 'Homework assignment created successfully!');
            $this->redirect('/homework/' . $homework->id);
            
        } catch (\Exception $e) {
            error_log('Homework creation error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'Failed to create homework assignment. Please try again.');
            $this->redirect('/homework/create');
        }
    }

    /**
     * Show specific homework assignment
     */
    public function show(int $id): void
    {
        $this->requireAuth();
        $user = $this->getAuthUser();
        
        $homework = Homework::find($id);
        
        if (!$homework || $homework->school_id !== $user->school_id) {
            $this->setFlashMessage('error', 'Homework assignment not found.');
            $this->redirect('/homework');
            return;
        }
        
        // Get related data
        $class = $homework->class();
        $subject = $homework->subject();
        $teacher = $homework->teacher();
        
        // Check if user can view this homework
        $canView = $this->canViewHomework($homework, $user);
        
        if (!$canView) {
            $this->setFlashMessage('error', 'You do not have permission to view this homework.');
            $this->redirect('/homework');
            return;
        }
        
        $this->render('homework/show', [
            'homework' => $homework,
            'class' => $class,
            'subject' => $subject,
            'teacher' => $teacher,
            'user' => $user
        ]);
    }

    /**
     * Show homework edit form
     */
    public function edit(int $id): void
    {
        $this->requireAuth(['teacher', 'admin']);
        $user = $this->getAuthUser();
        
        $homework = Homework::find($id);
        
        if (!$homework || $homework->school_id !== $user->school_id) {
            $this->setFlashMessage('error', 'Homework assignment not found.');
            $this->redirect('/homework');
            return;
        }
        
        // Check if user can edit this homework
        if ($user->role === 'teacher' && $homework->teacher_id !== $user->id) {
            $this->setFlashMessage('error', 'You can only edit your own homework assignments.');
            $this->redirect('/homework');
            return;
        }
        
        // Get classes and subjects for dropdowns
        $classes = SchoolClass::forSchool($user->school_id)->where('is_active', true)->get();
        $subjects = Subject::forSchool($user->school_id)->where('is_active', true)->get();
        
        $this->render('homework/edit', [
            'homework' => $homework,
            'classes' => $classes,
            'subjects' => $subjects,
            'user' => $user
        ]);
    }

    /**
     * Update homework assignment
     */
    public function update(int $id): void
    {
        $this->requireAuth(['teacher', 'admin']);
        $user = $this->getAuthUser();
        
        $homework = Homework::find($id);
        
        if (!$homework || $homework->school_id !== $user->school_id) {
            $this->setFlashMessage('error', 'Homework assignment not found.');
            $this->redirect('/homework');
            return;
        }
        
        // Check if user can edit this homework
        if ($user->role === 'teacher' && $homework->teacher_id !== $user->id) {
            $this->setFlashMessage('error', 'You can only edit your own homework assignments.');
            $this->redirect('/homework');
            return;
        }
        
        try {
            // Validate input
            $data = [
                'title' => trim($_POST['title'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'class_id' => (int) ($_POST['class_id'] ?? 0),
                'subject_id' => (int) ($_POST['subject_id'] ?? 0),
                'due_date' => $_POST['due_date'] ?? ''
            ];
            
            $homework->fill($data);
            $errors = $homework->validate();
            
            if (!empty($errors)) {
                $this->setFlashMessage('error', 'Please fix the following errors: ' . implode(', ', $errors));
                $this->redirect('/homework/' . $id . '/edit');
                return;
            }
            
            // Handle file upload if present
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = $this->handleFileUpload($_FILES['attachment'], $user->school_id);
                
                if ($uploadResult['success']) {
                    $homework->setAttachment($uploadResult['path']);
                } else {
                    $this->setFlashMessage('error', 'File upload failed: ' . implode(', ', $uploadResult['errors']));
                    $this->redirect('/homework/' . $id . '/edit');
                    return;
                }
            }
            
            // Save changes
            $homework->save();
            
            $this->setFlashMessage('success', 'Homework assignment updated successfully!');
            $this->redirect('/homework/' . $id);
            
        } catch (\Exception $e) {
            error_log('Homework update error: ' . $e->getMessage());
            $this->setFlashMessage('error', 'Failed to update homework assignment. Please try again.');
            $this->redirect('/homework/' . $id . '/edit');
        }
    }

    /**
     * Delete homework assignment
     */
    public function delete(int $id): void
    {
        $this->requireAuth(['teacher', 'admin']);
        $user = $this->getAuthUser();
        
        $homework = Homework::find($id);
        
        if (!$homework || $homework->school_id !== $user->school_id) {
            $this->jsonResponse(['success' => false, 'message' => 'Homework assignment not found.']);
            return;
        }
        
        // Check if user can delete this homework
        if ($user->role === 'teacher' && $homework->teacher_id !== $user->id) {
            $this->jsonResponse(['success' => false, 'message' => 'You can only delete your own homework assignments.']);
            return;
        }
        
        try {
            $homework->delete();
            $this->jsonResponse(['success' => true, 'message' => 'Homework assignment deleted successfully.']);
        } catch (\Exception $e) {
            error_log('Homework deletion error: ' . $e->getMessage());
            $this->jsonResponse(['success' => false, 'message' => 'Failed to delete homework assignment.']);
        }
    }

    /**
     * Download homework attachment
     */
    public function downloadAttachment(int $id): void
    {
        $this->requireAuth();
        $user = $this->getAuthUser();
        
        $homework = Homework::find($id);
        
        if (!$homework || $homework->school_id !== $user->school_id) {
            $this->setFlashMessage('error', 'Homework assignment not found.');
            $this->redirect('/homework');
            return;
        }
        
        if (!$homework->hasAttachment()) {
            $this->setFlashMessage('error', 'No attachment found for this homework.');
            $this->redirect('/homework/' . $id);
            return;
        }
        
        // Check if user can view this homework
        if (!$this->canViewHomework($homework, $user)) {
            $this->setFlashMessage('error', 'You do not have permission to download this attachment.');
            $this->redirect('/homework');
            return;
        }
        
        $filePath = public_path('uploads/' . $homework->attachment_path);
        
        if (!file_exists($filePath)) {
            $this->setFlashMessage('error', 'Attachment file not found.');
            $this->redirect('/homework/' . $id);
            return;
        }
        
        // Set headers for file download
        $fileName = $homework->getAttachmentFileName();
        $mimeType = mime_content_type($filePath);
        
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        
        // Output file
        readfile($filePath);
        exit;
    }

    /**
     * Get homework for student view
     */
    public function studentView(): void
    {
        $this->requireAuth(['student', 'parent']);
        $user = $this->getAuthUser();
        
        if ($user->role === 'student') {
            $student = Student::where('user_id', $user->id)->first();
            if (!$student) {
                $this->setFlashMessage('error', 'Student profile not found.');
                $this->redirect('/dashboard');
                return;
            }
            $homework = Homework::forStudent($student->id);
        } else { // parent
            // Get parent's children
            $children = Student::where('guardian_email', $user->email)
                             ->where('school_id', $user->school_id)
                             ->where('status', 'active')
                             ->get();
            
            if (empty($children)) {
                $this->setFlashMessage('error', 'No active children found.');
                $this->redirect('/dashboard');
                return;
            }
            
            // Get homework for all children
            $homework = [];
            foreach ($children as $child) {
                $childHomework = Homework::forStudent($child->id);
                foreach ($childHomework as $hw) {
                    $hw->student_name = $child->getFullName();
                    $homework[] = $hw;
                }
            }
            
            // Sort by due date
            usort($homework, function($a, $b) {
                return strtotime($a->due_date) - strtotime($b->due_date);
            });
        }
        
        $this->render('homework/student_view', [
            'homework' => $homework,
            'user' => $user,
            'children' => $children ?? null
        ]);
    }

    /**
     * Handle file upload for homework attachments
     */
    private function handleFileUpload(array $file, int $schoolId): array
    {
        // Validate file
        $errors = $this->validateHomeworkFile($file);
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        try {
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'homework_' . uniqid() . '.' . $extension;
            
            // Create upload directory
            $uploadDir = public_path('uploads/homework/' . $schoolId);
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $uploadPath = $uploadDir . '/' . $filename;
            $relativePath = 'homework/' . $schoolId . '/' . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                return [
                    'success' => true,
                    'path' => $relativePath,
                    'filename' => $filename
                ];
            } else {
                return ['success' => false, 'errors' => ['Failed to save file']];
            }
        } catch (\Exception $e) {
            return ['success' => false, 'errors' => ['Error saving file: ' . $e->getMessage()]];
        }
    }

    /**
     * Validate homework file upload
     */
    private function validateHomeworkFile(array $file): array
    {
        $errors = [];
        
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'No file was uploaded';
            return $errors;
        }
        
        // Check file size (max 10MB)
        $maxSize = 10 * 1024 * 1024; // 10MB
        if ($file['size'] > $maxSize) {
            $errors[] = 'File size must be less than 10MB';
        }
        
        // Check file type
        $allowedTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $errors[] = 'Only PDF, images, and Word documents are allowed';
        }
        
        return $errors;
    }

    /**
     * Check if user can view homework
     */
    private function canViewHomework(Homework $homework, $user): bool
    {
        // Admin and teachers can view all homework
        if (in_array($user->role, ['admin', 'teacher'])) {
            return true;
        }
        
        // Students can view homework for their class
        if ($user->role === 'student') {
            $student = Student::where('user_id', $user->id)->first();
            return $student && $student->class_id === $homework->class_id;
        }
        
        // Parents can view homework for their children's classes
        if ($user->role === 'parent') {
            $children = Student::where('guardian_email', $user->email)
                             ->where('school_id', $user->school_id)
                             ->where('status', 'active')
                             ->get();
            
            foreach ($children as $child) {
                if ($child->class_id === $homework->class_id) {
                    return true;
                }
            }
        }
        
        return false;
    }
}