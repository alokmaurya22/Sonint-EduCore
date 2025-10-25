<?php

namespace App\Core;

use App\Models\User;
use Exception;

/**
 * Authentication Manager
 * Handles user authentication, session management, and security features
 */
class Auth
{
    private $sessionManager;
    private $user = null;
    private $maxLoginAttempts = 5;
    private $lockoutDuration = 30; // minutes

    public function __construct(SessionManager $sessionManager = null)
    {
        $this->sessionManager = $sessionManager ?? new SessionManager();
        $this->loadUserFromSession();
    }

    /**
     * Attempt to authenticate user with credentials
     */
    public function attempt(string $identifier, string $password, bool $remember = false): bool
    {
        // Find user by email or username
        $user = User::findByEmail($identifier) ?? User::findByUsername($identifier);

        if (!$user) {
            return false;
        }

        // Check if account is locked
        if ($user->isLocked()) {
            throw new Exception('Account is temporarily locked due to multiple failed login attempts. Please try again later.');
        }

        // Check if account is active
        if (!$user->is_active) {
            throw new Exception('Account is deactivated. Please contact administrator.');
        }

        // Verify password
        if (!$user->verifyPassword($password)) {
            $user->recordFailedLogin();
            return false;
        }

        // Successful login
        $user->recordSuccessfulLogin();
        $this->login($user, $remember);
        
        return true;
    }

    /**
     * Log in a user
     */
    public function login($user, bool $remember = false): void
    {
        $this->user = $user;
        
        // Store user data in session
        $this->sessionManager->set('user_id', $user->id);
        $this->sessionManager->set('user_role', $user->role);
        $this->sessionManager->set('school_id', $user->school_id);
        $this->sessionManager->set('login_time', time());
        
        // Regenerate session ID for security
        $this->sessionManager->regenerate();
        
        // Set remember me cookie if requested
        if ($remember) {
            $this->setRememberToken($user);
        }
    }

    /**
     * Log out the current user
     */
    public function logout(): void
    {
        $this->user = null;
        
        // Clear session data
        $this->sessionManager->destroy();
        
        // Clear remember me cookie
        $this->clearRememberToken();
    }

    /**
     * Get the currently authenticated user
     */
    public function user()
    {
        return $this->user;
    }

    /**
     * Check if user is authenticated
     */
    public function check(): bool
    {
        return $this->user !== null;
    }

    /**
     * Check if user is a guest (not authenticated)
     */
    public function guest(): bool
    {
        return !$this->check();
    }

    /**
     * Get user ID
     */
    public function id(): ?int
    {
        return $this->user ? $this->user->id : null;
    }

    /**
     * Check if user has specific role
     */
    public function hasRole(string $role): bool
    {
        return $this->user && $this->user->hasRole($role);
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
     * Get user's school ID
     */
    public function schoolId(): ?int
    {
        return $this->user ? $this->user->school_id : null;
    }

    /**
     * Load user from session
     */
    private function loadUserFromSession(): void
    {
        $userId = $this->sessionManager->get('user_id');
        
        if ($userId) {
            $this->user = User::find($userId);
            
            // Check if user still exists and is active
            if (!$this->user || !$this->user->is_active) {
                $this->logout();
                return;
            }
            
            // Check session timeout (24 hours)
            $loginTime = $this->sessionManager->get('login_time', 0);
            if (time() - $loginTime > 86400) {
                $this->logout();
                return;
            }
        } else {
            // Try to load from remember me cookie
            $this->loadUserFromRememberToken();
        }
    }

    /**
     * Set remember me token
     */
    private function setRememberToken(User $user): void
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        
        // Store hashed token in database (you might want to create a remember_tokens table)
        // For now, we'll use a simple cookie approach
        
        setcookie('remember_token', $token, time() + (86400 * 30), '/', '', true, true); // 30 days
        setcookie('remember_user', $user->id, time() + (86400 * 30), '/', '', true, true);
    }

    /**
     * Load user from remember me token
     */
    private function loadUserFromRememberToken(): void
    {
        if (isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_user'])) {
            $userId = $_COOKIE['remember_user'];
            $user = User::find($userId);
            
            if ($user && $user->is_active) {
                $this->login($user, false);
            } else {
                $this->clearRememberToken();
            }
        }
    }

    /**
     * Clear remember me token
     */
    private function clearRememberToken(): void
    {
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        setcookie('remember_user', '', time() - 3600, '/', '', true, true);
    }

    /**
     * Generate password reset token
     */
    public function generatePasswordResetToken(string $email): ?string
    {
        $user = User::findByEmail($email);
        
        if (!$user) {
            return null;
        }
        
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        
        // Store token with expiration (you might want to create a password_resets table)
        // For now, we'll store it in the user record
        $user->password_reset_token = $hashedToken;
        $user->password_reset_expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        $user->save();
        
        return $token;
    }

    /**
     * Reset password using token
     */
    public function resetPassword(string $token, string $newPassword): bool
    {
        $hashedToken = hash('sha256', $token);
        
        // Find user with matching token
        $user = User::where('password_reset_token', $hashedToken)
                   ->where('password_reset_expires', '>', date('Y-m-d H:i:s'))
                   ->first();
        
        if (!$user) {
            return false;
        }
        
        // Update password and clear reset token
        $user->setPassword($newPassword);
        $user->password_reset_token = null;
        $user->password_reset_expires = null;
        $user->unlockAccount(); // Unlock account if it was locked
        $user->save();
        
        return true;
    }

    /**
     * Validate password strength
     */
    public function validatePassword(string $password): array
    {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }
        
        return $errors;
    }

    /**
     * Change user password
     */
    public function changePassword(string $currentPassword, string $newPassword): bool
    {
        if (!$this->user) {
            return false;
        }
        
        // Verify current password
        if (!$this->user->verifyPassword($currentPassword)) {
            return false;
        }
        
        // Validate new password
        $errors = $this->validatePassword($newPassword);
        if (!empty($errors)) {
            throw new Exception('Password validation failed: ' . implode(', ', $errors));
        }
        
        // Update password
        $this->user->setPassword($newPassword);
        $this->user->save();
        
        return true;
    }
}