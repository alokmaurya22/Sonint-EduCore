<?php

namespace App\Core;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;

/**
 * Authorization Service
 * Handles role-based and permission-based access control
 */
class Authorization
{
    private $user;
    private $cache = [];

    public function __construct($user = null)
    {
        $this->user = $user;
    }

    /**
     * Set the user for authorization checks
     */
    public function setUser($user): self
    {
        $this->user = $user;
        $this->cache = []; // Clear cache when user changes
        return $this;
    }

    /**
     * Check if user has specific role
     */
    public function hasRole(string $role): bool
    {
        if (!$this->user) {
            return false;
        }

        return $this->user->role === $role;
    }

    /**
     * Check if user has any of the specified roles
     */
    public function hasAnyRole(array $roles): bool
    {
        if (!$this->user) {
            return false;
        }

        return in_array($this->user->role, $roles);
    }

    /**
     * Check if user has specific permission
     */
    public function hasPermission(string $permission): bool
    {
        if (!$this->user) {
            return false;
        }

        // Check cache first
        $cacheKey = "permission_{$permission}";
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $hasPermission = $this->checkPermission($permission);
        $this->cache[$cacheKey] = $hasPermission;

        return $hasPermission;
    }

    /**
     * Check if user has any of the specified permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has all specified permissions
     */
    public function hasAllPermissions(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check permission through role-based system or direct assignment
     */
    private function checkPermission(string $permission): bool
    {
        // First check direct user permissions
        if ($this->hasDirectPermission($permission)) {
            return true;
        }

        // Then check role-based permissions
        return $this->hasRolePermission($permission);
    }

    /**
     * Check if user has direct permission assignment
     */
    private function hasDirectPermission(string $permission): bool
    {
        // This would query the user_permissions table
        // For now, we'll implement basic role-based permissions
        return false;
    }

    /**
     * Check if user's role has the permission
     */
    private function hasRolePermission(string $permission): bool
    {
        // Get default permissions for user's role
        $rolePermissions = Role::getDefaultPermissions($this->user->role);
        
        return in_array($permission, $rolePermissions);
    }

    /**
     * Check if user can access specific module
     */
    public function canAccessModule(string $module): bool
    {
        if (!$this->user) {
            return false;
        }

        $modulePermissions = [
            'student' => ['view_students', 'manage_students'],
            'attendance' => ['view_attendance', 'manage_attendance'],
            'fee' => ['view_fees', 'manage_fees'],
            'exam' => ['view_exams', 'manage_exams'],
            'library' => ['view_library', 'manage_library'],
            'notice' => ['view_notices', 'manage_notices'],
            'homework' => ['view_homework', 'manage_homework'],
            'report' => ['view_reports', 'view_student_reports'],
            'user' => ['view_users', 'manage_users'],
            'system' => ['manage_school_settings', 'manage_classes']
        ];

        if (!isset($modulePermissions[$module])) {
            return false;
        }

        return $this->hasAnyPermission($modulePermissions[$module]);
    }

    /**
     * Check if user can perform specific action on resource
     */
    public function can(string $action, string $resource, $resourceId = null): bool
    {
        if (!$this->user) {
            return false;
        }

        // Build permission name
        $permission = $action . '_' . $resource;

        // Check basic permission
        if (!$this->hasPermission($permission)) {
            return false;
        }

        // Additional checks for specific resources
        return $this->checkResourceAccess($resource, $resourceId);
    }

    /**
     * Check resource-specific access rules
     */
    private function checkResourceAccess(string $resource, $resourceId = null): bool
    {
        switch ($resource) {
            case 'student':
                return $this->canAccessStudent($resourceId);
            
            case 'attendance':
                return $this->canAccessAttendance($resourceId);
            
            case 'fee':
                return $this->canAccessFee($resourceId);
            
            case 'exam':
                return $this->canAccessExam($resourceId);
            
            default:
                return true;
        }
    }

    /**
     * Check if user can access specific student
     */
    private function canAccessStudent($studentId): bool
    {
        switch ($this->user->role) {
            case 'admin':
            case 'teacher':
                // Admin and teachers can access all students in their school
                return true;
            
            case 'parent':
                // Parents can only access their own children
                return $this->isParentOfStudent($studentId);
            
            case 'student':
                // Students can only access their own record
                return $this->isOwnStudentRecord($studentId);
            
            default:
                return false;
        }
    }

    /**
     * Check if user can access attendance records
     */
    private function canAccessAttendance($attendanceId): bool
    {
        switch ($this->user->role) {
            case 'admin':
            case 'teacher':
                return true;
            
            case 'parent':
            case 'student':
                // Would need to check if attendance record belongs to user/child
                return true; // Simplified for now
            
            default:
                return false;
        }
    }

    /**
     * Check if user can access fee records
     */
    private function canAccessFee($feeId): bool
    {
        switch ($this->user->role) {
            case 'admin':
                return true;
            
            case 'parent':
            case 'student':
                // Would need to check if fee record belongs to user/child
                return true; // Simplified for now
            
            default:
                return false;
        }
    }

    /**
     * Check if user can access exam records
     */
    private function canAccessExam($examId): bool
    {
        switch ($this->user->role) {
            case 'admin':
            case 'teacher':
                return true;
            
            case 'parent':
            case 'student':
                // Would need to check if exam record belongs to user/child
                return true; // Simplified for now
            
            default:
                return false;
        }
    }

    /**
     * Check if user is parent of specific student
     */
    private function isParentOfStudent($studentId): bool
    {
        // This would query the database to check parent-child relationship
        // For now, we'll return true as a placeholder
        return true;
    }

    /**
     * Check if user is accessing their own student record
     */
    private function isOwnStudentRecord($studentId): bool
    {
        // This would check if the user's student record matches the requested ID
        // For now, we'll return true as a placeholder
        return true;
    }

    /**
     * Get all permissions for current user
     */
    public function getUserPermissions(): array
    {
        if (!$this->user) {
            return [];
        }

        return Role::getDefaultPermissions($this->user->role);
    }

    /**
     * Check if user belongs to same school as resource
     */
    public function sameSchool($resourceSchoolId): bool
    {
        if (!$this->user) {
            return false;
        }

        return $this->user->school_id === $resourceSchoolId;
    }

    /**
     * Get user's school ID
     */
    public function getSchoolId(): ?int
    {
        return $this->user ? $this->user->school_id : null;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is teacher
     */
    public function isTeacher(): bool
    {
        return $this->hasRole('teacher');
    }

    /**
     * Check if user is parent
     */
    public function isParent(): bool
    {
        return $this->hasRole('parent');
    }

    /**
     * Check if user is student
     */
    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    /**
     * Clear permission cache
     */
    public function clearCache(): void
    {
        $this->cache = [];
    }
}