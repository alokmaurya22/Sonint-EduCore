<?php

namespace App\Models;

use App\Core\Model;

/**
 * Permission Model
 * Represents system permissions
 */
class Permission extends Model
{
    protected $table = 'permissions';
    
    protected $fillable = [
        'name',
        'display_name',
        'description',
        'module',
        'is_active'
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    // Permission modules
    const MODULE_USER = 'user';
    const MODULE_STUDENT = 'student';
    const MODULE_ATTENDANCE = 'attendance';
    const MODULE_FEE = 'fee';
    const MODULE_EXAM = 'exam';
    const MODULE_LIBRARY = 'library';
    const MODULE_NOTICE = 'notice';
    const MODULE_HOMEWORK = 'homework';
    const MODULE_REPORT = 'report';
    const MODULE_SYSTEM = 'system';

    /**
     * Get roles that have this permission
     */
    public function roles(): array
    {
        return Role::whereIn('id', function($query) {
            $query->select('role_id')
                  ->from('role_permissions')
                  ->where('permission_id', $this->id);
        })->get();
    }

    /**
     * Check if permission is assigned to any role
     */
    public function isAssigned(): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count FROM role_permissions 
            WHERE permission_id = ?
        ");
        $stmt->execute([$this->id]);
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }

    /**
     * Create default system permissions
     */
    public static function createDefaultPermissions(): array
    {
        $permissions = [
            // User Management
            [
                'name' => 'manage_users',
                'display_name' => 'Manage Users',
                'description' => 'Create, edit, and delete user accounts',
                'module' => self::MODULE_USER
            ],
            [
                'name' => 'view_users',
                'display_name' => 'View Users',
                'description' => 'View user accounts and profiles',
                'module' => self::MODULE_USER
            ],

            // Student Management
            [
                'name' => 'manage_students',
                'display_name' => 'Manage Students',
                'description' => 'Add, edit, and manage student records',
                'module' => self::MODULE_STUDENT
            ],
            [
                'name' => 'view_students',
                'display_name' => 'View Students',
                'description' => 'View student information and profiles',
                'module' => self::MODULE_STUDENT
            ],
            [
                'name' => 'view_child_profile',
                'display_name' => 'View Child Profile',
                'description' => 'View own child\'s profile and information',
                'module' => self::MODULE_STUDENT
            ],

            // Attendance Management
            [
                'name' => 'manage_attendance',
                'display_name' => 'Manage Attendance',
                'description' => 'Mark and manage student attendance',
                'module' => self::MODULE_ATTENDANCE
            ],
            [
                'name' => 'view_attendance',
                'display_name' => 'View Attendance',
                'description' => 'View attendance records',
                'module' => self::MODULE_ATTENDANCE
            ],
            [
                'name' => 'view_child_attendance',
                'display_name' => 'View Child Attendance',
                'description' => 'View own child\'s attendance records',
                'module' => self::MODULE_ATTENDANCE
            ],

            // Fee Management
            [
                'name' => 'manage_fees',
                'display_name' => 'Manage Fees',
                'description' => 'Manage fee structure and payments',
                'module' => self::MODULE_FEE
            ],
            [
                'name' => 'view_fees',
                'display_name' => 'View Fees',
                'description' => 'View fee information and payment status',
                'module' => self::MODULE_FEE
            ],
            [
                'name' => 'view_child_fees',
                'display_name' => 'View Child Fees',
                'description' => 'View own child\'s fee information',
                'module' => self::MODULE_FEE
            ],

            // Examination Management
            [
                'name' => 'manage_exams',
                'display_name' => 'Manage Exams',
                'description' => 'Create and manage examinations',
                'module' => self::MODULE_EXAM
            ],
            [
                'name' => 'view_exams',
                'display_name' => 'View Exams',
                'description' => 'View examination information and results',
                'module' => self::MODULE_EXAM
            ],
            [
                'name' => 'view_child_exams',
                'display_name' => 'View Child Exams',
                'description' => 'View own child\'s examination results',
                'module' => self::MODULE_EXAM
            ],

            // Library Management
            [
                'name' => 'manage_library',
                'display_name' => 'Manage Library',
                'description' => 'Manage library books and inventory',
                'module' => self::MODULE_LIBRARY
            ],
            [
                'name' => 'view_library',
                'display_name' => 'View Library',
                'description' => 'View library catalog and book status',
                'module' => self::MODULE_LIBRARY
            ],

            // Notice Management
            [
                'name' => 'manage_notices',
                'display_name' => 'Manage Notices',
                'description' => 'Create and manage school notices',
                'module' => self::MODULE_NOTICE
            ],
            [
                'name' => 'view_notices',
                'display_name' => 'View Notices',
                'description' => 'View school notices and announcements',
                'module' => self::MODULE_NOTICE
            ],

            // Homework Management
            [
                'name' => 'manage_homework',
                'display_name' => 'Manage Homework',
                'description' => 'Assign and manage homework',
                'module' => self::MODULE_HOMEWORK
            ],
            [
                'name' => 'view_homework',
                'display_name' => 'View Homework',
                'description' => 'View homework assignments',
                'module' => self::MODULE_HOMEWORK
            ],
            [
                'name' => 'view_child_homework',
                'display_name' => 'View Child Homework',
                'description' => 'View own child\'s homework assignments',
                'module' => self::MODULE_HOMEWORK
            ],

            // Reporting
            [
                'name' => 'view_reports',
                'display_name' => 'View Reports',
                'description' => 'Access system reports and analytics',
                'module' => self::MODULE_REPORT
            ],
            [
                'name' => 'view_student_reports',
                'display_name' => 'View Student Reports',
                'description' => 'View student-specific reports',
                'module' => self::MODULE_REPORT
            ],

            // System Management
            [
                'name' => 'manage_school_settings',
                'display_name' => 'Manage School Settings',
                'description' => 'Configure school settings and preferences',
                'module' => self::MODULE_SYSTEM
            ],
            [
                'name' => 'manage_teachers',
                'display_name' => 'Manage Teachers',
                'description' => 'Add and manage teacher accounts',
                'module' => self::MODULE_USER
            ],
            [
                'name' => 'manage_classes',
                'display_name' => 'Manage Classes',
                'description' => 'Create and manage class structure',
                'module' => self::MODULE_SYSTEM
            ],
            [
                'name' => 'view_profile',
                'display_name' => 'View Profile',
                'description' => 'View own profile information',
                'module' => self::MODULE_USER
            ]
        ];

        $createdPermissions = [];
        foreach ($permissions as $permissionData) {
            $permission = static::create($permissionData);
            $createdPermissions[] = $permission;
        }

        return $createdPermissions;
    }

    /**
     * Find permission by name
     */
    public static function findByName(string $name): ?self
    {
        return static::where('name', $name)->first();
    }

    /**
     * Get permissions by module
     */
    public static function getByModule(string $module): array
    {
        return static::where('module', $module)
                    ->where('is_active', true)
                    ->get();
    }

    /**
     * Get all active permissions
     */
    public static function getActive(): array
    {
        return static::where('is_active', true)->get();
    }

    /**
     * Validate permission data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'name' => 'required|string|max:100|unique:permissions,name,' . ($this->id ?? 'NULL'),
            'display_name' => 'required|string|max:200',
            'module' => 'required|string|max:50'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}