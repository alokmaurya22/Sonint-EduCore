<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\View;
use App\Core\Container;
use App\Core\Auth;
use App\Models\School;
use App\Models\User;
use App\Core\ValidationException;

/**
 * School Controller
 * Handles school management operations for multi-tenant setup
 */
class SchoolController extends Controller
{
    private Auth $auth;

    public function __construct()
    {
        $this->auth = Container::getInstance()->get(Auth::class);
    }

    /**
     * Display list of all schools (Super Admin only)
     */
    public function index()
    {
        // Only super admin can view all schools
        if (!$this->auth->user() || $this->auth->user()->role !== 'admin') {
            return $this->unauthorized();
        }

        $schools = School::orderBy('created_at', 'DESC')->get();
        
        return View::render('schools/index', [
            'schools' => $schools,
            'title' => 'School Management'
        ]);
    }

    /**
     * Show school registration form
     */
    public function create()
    {
        return View::render('schools/create', [
            'title' => 'Register New School'
        ]);
    }

    /**
     * Store new school
     */
    public function store(Request $request)
    {
        try {
            $data = $request->all();
            
            // Validate input
            $errors = $this->validateSchoolData($data);
            if (!empty($errors)) {
                return View::render('schools/create', [
                    'errors' => $errors,
                    'old' => $data,
                    'title' => 'Register New School'
                ]);
            }

            // Generate unique school code if not provided
            if (empty($data['code'])) {
                $data['code'] = $this->generateSchoolCode($data['name']);
            }

            // Create school
            $school = School::createSchool($data);

            // Create default admin user for the school
            $this->createDefaultAdmin($school, $data);

            return $this->redirect('/schools/' . $school->id . '?success=School registered successfully');

        } catch (ValidationException $e) {
            return View::render('schools/create', [
                'errors' => [$e->getMessage()],
                'old' => $data ?? [],
                'title' => 'Register New School'
            ]);
        } catch (\Exception $e) {
            return View::render('schools/create', [
                'errors' => ['Failed to create school: ' . $e->getMessage()],
                'old' => $data ?? [],
                'title' => 'Register New School'
            ]);
        }
    }

    /**
     * Show school details
     */
    public function show(int $id)
    {
        $school = School::find($id);
        if (!$school) {
            return $this->notFound();
        }

        // Check access permissions
        if (!$this->canAccessSchool($school)) {
            return $this->unauthorized();
        }

        return View::render('schools/show', [
            'school' => $school,
            'studentCount' => $school->getStudentCount(),
            'teacherCount' => $school->getTeacherCount(),
            'title' => $school->name
        ]);
    }

    /**
     * Show school edit form
     */
    public function edit(int $id)
    {
        $school = School::find($id);
        if (!$school) {
            return $this->notFound();
        }

        // Check access permissions
        if (!$this->canEditSchool($school)) {
            return $this->unauthorized();
        }

        return View::render('schools/edit', [
            'school' => $school,
            'title' => 'Edit ' . $school->name
        ]);
    }

    /**
     * Update school
     */
    public function update(int $id, Request $request)
    {
        $school = School::find($id);
        if (!$school) {
            return $this->notFound();
        }

        // Check access permissions
        if (!$this->canEditSchool($school)) {
            return $this->unauthorized();
        }

        try {
            $data = $request->all();
            
            // Validate input
            $errors = $this->validateSchoolData($data, $school->id);
            if (!empty($errors)) {
                return View::render('schools/edit', [
                    'school' => $school,
                    'errors' => $errors,
                    'title' => 'Edit ' . $school->name
                ]);
            }

            // Update school
            $school->fill($data);
            $school->save();

            return $this->redirect('/schools/' . $school->id . '?success=School updated successfully');

        } catch (ValidationException $e) {
            return View::render('schools/edit', [
                'school' => $school,
                'errors' => [$e->getMessage()],
                'title' => 'Edit ' . $school->name
            ]);
        } catch (\Exception $e) {
            return View::render('schools/edit', [
                'school' => $school,
                'errors' => ['Failed to update school: ' . $e->getMessage()],
                'title' => 'Edit ' . $school->name
            ]);
        }
    }

    /**
     * Suspend school subscription
     */
    public function suspend(int $id)
    {
        $school = School::find($id);
        if (!$school) {
            return $this->jsonResponse(['success' => false, 'message' => 'School not found'], 404);
        }

        // Only super admin can suspend schools
        if (!$this->auth->user() || $this->auth->user()->role !== 'admin') {
            return $this->jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $school->suspend();
        
        return $this->jsonResponse([
            'success' => true,
            'message' => 'School subscription suspended successfully'
        ]);
    }

    /**
     * Activate school subscription
     */
    public function activate(int $id)
    {
        $school = School::find($id);
        if (!$school) {
            return $this->jsonResponse(['success' => false, 'message' => 'School not found'], 404);
        }

        // Only super admin can activate schools
        if (!$this->auth->user() || $this->auth->user()->role !== 'admin') {
            return $this->jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $school->activate();
        
        return $this->jsonResponse([
            'success' => true,
            'message' => 'School subscription activated successfully'
        ]);
    }

    /**
     * Mark setup fee as paid
     */
    public function markSetupFeePaid(int $id)
    {
        $school = School::find($id);
        if (!$school) {
            return $this->jsonResponse(['success' => false, 'message' => 'School not found'], 404);
        }

        // Only super admin can mark setup fee as paid
        if (!$this->auth->user() || $this->auth->user()->role !== 'admin') {
            return $this->jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $school->markSetupFeePaid();
        
        return $this->jsonResponse([
            'success' => true,
            'message' => 'Setup fee marked as paid successfully'
        ]);
    }

    /**
     * Get school configuration
     */
    public function getConfig(int $id)
    {
        $school = School::find($id);
        if (!$school) {
            return $this->jsonResponse(['success' => false, 'message' => 'School not found'], 404);
        }

        // Check access permissions
        if (!$this->canAccessSchool($school)) {
            return $this->jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return $this->jsonResponse([
            'success' => true,
            'data' => [
                'id' => $school->id,
                'name' => $school->name,
                'code' => $school->code,
                'subscription_status' => $school->subscription_status,
                'setup_fee_paid' => $school->setup_fee_paid,
                'monthly_fee' => $school->monthly_fee,
                'student_count' => $school->getStudentCount(),
                'teacher_count' => $school->getTeacherCount()
            ]
        ]);
    }

    /**
     * Validate school data
     */
    private function validateSchoolData(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        // Required fields
        if (empty($data['name'])) {
            $errors[] = 'School name is required';
        } elseif (strlen($data['name']) > 200) {
            $errors[] = 'School name must not exceed 200 characters';
        }

        // Validate school code
        if (!empty($data['code'])) {
            if (strlen($data['code']) > 20) {
                $errors[] = 'School code must not exceed 20 characters';
            }
            
            // Check uniqueness
            $existing = School::where('code', $data['code']);
            if ($excludeId) {
                $existing = $existing->where('id', '!=', $excludeId);
            }
            if ($existing->first()) {
                $errors[] = 'School code already exists';
            }
        }

        // Validate email
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }

        // Validate phone
        if (!empty($data['phone']) && strlen($data['phone']) > 20) {
            $errors[] = 'Phone number must not exceed 20 characters';
        }

        // Validate subscription status
        if (!empty($data['subscription_status']) && 
            !in_array($data['subscription_status'], ['active', 'suspended', 'expired'])) {
            $errors[] = 'Invalid subscription status';
        }

        // Validate monthly fee
        if (!empty($data['monthly_fee']) && (!is_numeric($data['monthly_fee']) || $data['monthly_fee'] < 0)) {
            $errors[] = 'Monthly fee must be a positive number';
        }

        return $errors;
    }

    /**
     * Generate unique school code from name
     */
    private function generateSchoolCode(string $name): string
    {
        // Create base code from name
        $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 6));
        
        // Ensure uniqueness
        $counter = 1;
        $originalCode = $code;
        
        while (School::where('code', $code)->first()) {
            $code = $originalCode . $counter;
            $counter++;
        }
        
        return $code;
    }

    /**
     * Create default admin user for new school
     */
    private function createDefaultAdmin(School $school, array $schoolData): void
    {
        $adminData = [
            'username' => $school->code . '_admin',
            'email' => $schoolData['admin_email'] ?? $school->email,
            'password' => $schoolData['admin_password'] ?? 'admin123',
            'role' => 'admin',
            'school_id' => $school->id,
            'is_active' => true
        ];

        $user = new User();
        $user->fill($adminData);
        $user->password_hash = password_hash($adminData['password'], PASSWORD_DEFAULT);
        $user->save();
    }

    /**
     * Check if current user can access school
     */
    private function canAccessSchool(School $school): bool
    {
        $user = $this->auth->user();
        if (!$user) {
            return false;
        }

        // Super admin can access all schools
        if ($user->role === 'admin' && !isset($user->school_id)) {
            return true;
        }

        // Users can only access their own school
        return $user->school_id === $school->id;
    }

    /**
     * Check if current user can edit school
     */
    private function canEditSchool(School $school): bool
    {
        $user = $this->auth->user();
        if (!$user) {
            return false;
        }

        // Super admin can edit all schools
        if ($user->role === 'admin' && !isset($user->school_id)) {
            return true;
        }

        // School admin can edit their own school
        return $user->school_id === $school->id && $user->role === 'admin';
    }
}