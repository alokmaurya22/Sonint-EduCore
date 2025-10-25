<?php

namespace App\Models;

use App\Core\Model;

/**
 * Role Model
 * Represents user roles in the system
 */
class Role extends Model
{
    protected $table = 'roles';
    
    protected $fillable = [
        'name',
        'display_name',
        'description',
        'school_id',
        'is_active'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    // Default system roles
    const ADMIN = 'admin';
    const TEACHER = 'teacher';
    const PARENT = 'parent';
    const STUDENT = 'student';

    /**
     * Get users with this role
     */
    public function users(): array
    {
        return User::where('role', $this->name)->get();
    }

    /**
     * Get permissions for this role
     */
    public function permissions(): array
    {
        return Permission::whereIn('id', function($query) {
            $query->select('permission_id')
                  ->from('role_permissions')
                  ->where('role_id', $this->id);
        })->get();
    }

    /**
     * Check if role has specific permission
     */
    public function hasPermission(string $permission): bool
    {
        $permissions = $this->permissions();
        
        foreach ($permissions as $perm) {
            if ($perm->name === $permission) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Assign permission to role
     */
    public function assignPermission(int $permissionId): bool
    {
        // Check if already assigned
        $existing = $this->db->prepare("
            SELECT id FROM role_permissions 
            WHERE role_id = ? AND permission_id = ?
        ");
        $existing->execute([$this->id, $permissionId]);
        
        if ($existing->fetch()) {
            return true; // Already assigned
        }
        
        // Assign permission
        $stmt = $this->db->prepare("
            INSERT INTO role_permissions (role_id, permission_id, created_at) 
            VALUES (?, ?, ?)
        ");
        
        return $stmt->execute([$this->id, $permissionId, date('Y-m-d H:i:s')]);
    }

    /**
     * Remove permission from role
     */
    public function removePermission(int $permissionId): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM role_permissions 
            WHERE role_id = ? AND permission_id = ?
        ");
        
        return $stmt->execute([$this->id, $permissionId]);
    }

    /**
     * Get default permissions for system roles
     */
    public static function getDefaultPermissions(string $roleName): array
    {
        $permissions = [
            self::ADMIN => [
                'manage_users',
                'manage_students',
                'manage_teachers',
                'manage_classes',
                'manage_fees',
                'manage_exams',
                'manage_attendance',
                'manage_library',
                'manage_notices',
                'manage_homework',
                'view_reports',
                'manage_school_settings'
            ],
            self::TEACHER => [
                'view_students',
                'manage_attendance',
                'manage_homework',
                'manage_exams',
                'view_student_reports',
                'manage_notices'
            ],
            self::PARENT => [
                'view_child_profile',
                'view_child_attendance',
                'view_child_fees',
                'view_child_exams',
                'view_child_homework',
                'view_notices'
            ],
            self::STUDENT => [
                'view_profile',
                'view_attendance',
                'view_fees',
                'view_exams',
                'view_homework',
                'view_notices'
            ]
        ];

        return $permissions[$roleName] ?? [];
    }

    /**
     * Create default system roles for a school
     */
    public static function createDefaultRoles(int $schoolId): array
    {
        $roles = [
            [
                'name' => self::ADMIN,
                'display_name' => 'Administrator',
                'description' => 'Full system access and management',
                'school_id' => $schoolId
            ],
            [
                'name' => self::TEACHER,
                'display_name' => 'Teacher',
                'description' => 'Teaching staff with classroom management access',
                'school_id' => $schoolId
            ],
            [
                'name' => self::PARENT,
                'display_name' => 'Parent/Guardian',
                'description' => 'Parent access to child information',
                'school_id' => $schoolId
            ],
            [
                'name' => self::STUDENT,
                'display_name' => 'Student',
                'description' => 'Student access to personal information',
                'school_id' => $schoolId
            ]
        ];

        $createdRoles = [];
        foreach ($roles as $roleData) {
            $role = static::create($roleData);
            $createdRoles[] = $role;
        }

        return $createdRoles;
    }

    /**
     * Find role by name for specific school
     */
    public static function findByName(string $name, int $schoolId): ?self
    {
        return static::where('name', $name)
                    ->where('school_id', $schoolId)
                    ->first();
    }

    /**
     * Get active roles for school
     */
    public static function getActiveRoles(int $schoolId): array
    {
        return static::where('school_id', $schoolId)
                    ->where('is_active', true)
                    ->get();
    }

    /**
     * Validate role data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:50',
            'display_name' => 'required|string|max:100',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}