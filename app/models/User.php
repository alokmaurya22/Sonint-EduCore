<?php

namespace App\Models;

use App\Core\Model;

/**
 * User Model
 * Represents system users (admin, teacher, parent, student)
 */
class User extends Model
{
    protected $table = 'users';
    
    protected $fillable = [
        'username',
        'email',
        'password_hash',
        'role',
        'school_id',
        'is_active'
    ];

    protected $guarded = [
        'id',
        'last_login',
        'failed_login_attempts',
        'locked_until',
        'created_at',
        'updated_at'
    ];

    /**
     * Hash password before saving
     */
    public function setPassword(string $password): void
    {
        $this->password_hash = password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Verify password
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password_hash);
    }

    /**
     * Get user's school
     */
    public function school(): ?School
    {
        return School::find($this->school_id);
    }

    /**
     * Get student profile if user is a student
     */
    public function student(): ?Student
    {
        if ($this->role !== 'student') {
            return null;
        }
        
        return Student::where('user_id', $this->id)->first();
    }

    /**
     * Check if user has specific role
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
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
     * Check if account is locked
     */
    public function isLocked(): bool
    {
        return $this->locked_until && strtotime($this->locked_until) > time();
    }

    /**
     * Lock user account
     */
    public function lockAccount(int $minutes = 30): void
    {
        $this->locked_until = date('Y-m-d H:i:s', time() + ($minutes * 60));
        $this->save();
    }

    /**
     * Unlock user account
     */
    public function unlockAccount(): void
    {
        $this->locked_until = null;
        $this->failed_login_attempts = 0;
        $this->save();
    }

    /**
     * Record failed login attempt
     */
    public function recordFailedLogin(): void
    {
        $this->failed_login_attempts++;
        
        if ($this->failed_login_attempts >= 5) {
            $this->lockAccount();
        } else {
            $this->save();
        }
    }

    /**
     * Record successful login
     */
    public function recordSuccessfulLogin(): void
    {
        $this->last_login = date('Y-m-d H:i:s');
        $this->failed_login_attempts = 0;
        $this->locked_until = null;
        $this->save();
    }

    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?self
    {
        return static::where('email', $email)->first();
    }

    /**
     * Find user by username
     */
    public static function findByUsername(string $username): ?self
    {
        return static::where('username', $username)->first();
    }

    /**
     * Get users by role for specific school
     */
    public static function byRole(string $role, int $schoolId): array
    {
        return static::where('role', $role)
                    ->where('school_id', $schoolId)
                    ->where('is_active', true)
                    ->get();
    }

    /**
     * Validate user data
     */
    public function validate(array $rules = []): array
    {
        $defaultRules = [
            'username' => 'required|string|max:50|unique:users,username,' . ($this->id ?? 'NULL'),
            'email' => 'required|email|max:100|unique:users,email,' . ($this->id ?? 'NULL'),
            'role' => 'required|in:admin,teacher,parent,student',
            'school_id' => 'required|integer|exists:schools,id'
        ];

        return parent::validate(array_merge($defaultRules, $rules));
    }
}