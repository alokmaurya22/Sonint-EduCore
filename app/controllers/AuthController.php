<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Models\User;
use Exception;

/**
 * Authentication Controller - API Only
 * Handles user login, logout, password reset, and account management
 */
class AuthController extends Controller
{
    private $auth;

    public function __construct()
    {
        parent::__construct();
        $this->auth = $this->container->get(Auth::class);
    }

    /**
     * Get authentication status
     */
    public function showLogin(): void
    {
        $this->success([
            'authenticated' => $this->auth->check(),
            'message' => $this->auth->check() ? 'Already logged in' : 'Please login'
        ]);
    }

    /**
     * Handle login attempt - API
     */
    public function login(): void
    {
        try {
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'identifier' => 'required|string|max:100',
                'password' => 'required|string|min:1',
                'remember' => 'boolean'
            ]);

            if (!empty($errors)) {
                $this->error('Validation failed', $errors);
                return;
            }

            $identifier = $this->request->post('identifier');
            $password = $this->request->post('password');
            $remember = $this->request->post('remember', false);

            if ($this->auth->attempt($identifier, $password, $remember)) {
                $user = $this->auth->user();
                $this->success([
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role->name ?? null
                    ],
                    'token' => $this->session->getId()
                ], 'Login successful');
            } else {
                $this->error('Invalid credentials', [], 401);
            }
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    /**
     * Handle logout - API
     */
    public function logout(): void
    {
        $this->auth->logout();
        $this->success([], 'Logged out successfully');
    }

    /**
     * Forgot password status
     */
    public function showForgotPassword(): void
    {
        $this->success([
            'message' => 'Send POST request with email to request password reset'
        ]);
    }

    /**
     * Handle forgot password request - API
     */
    public function forgotPassword(): void
    {
        try {
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'email' => 'required|email|max:100'
            ]);

            if (!empty($errors)) {
                $this->error('Validation failed', $errors);
                return;
            }

            $email = $this->request->post('email');
            $token = $this->auth->generatePasswordResetToken($email);

            if ($token) {
                $resetUrl = $this->request->getBaseUrl() . '/reset-password?token=' . $token;
                $this->success([
                    'token' => $token,
                    'reset_url' => $resetUrl
                ], 'Password reset token generated');
            } else {
                $this->error('No account found with that email address');
            }
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    /**
     * Show reset password form info
     */
    public function showResetPassword(): void
    {
        $token = $this->request->get('token');
        
        if (!$token) {
            $this->error('Invalid reset token');
            return;
        }

        $this->success([
            'token' => $token,
            'message' => 'Send POST request with token and new password'
        ]);
    }

    /**
     * Handle password reset - API
     */
    public function resetPassword(): void
    {
        try {
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'token' => 'required|string',
                'password' => 'required|string|min:8',
                'password_confirmation' => 'required|string|same:password'
            ]);

            if (!empty($errors)) {
                $this->error('Validation failed', $errors);
                return;
            }

            $token = $this->request->post('token');
            $password = $this->request->post('password');

            $passwordErrors = $this->auth->validatePassword($password);
            if (!empty($passwordErrors)) {
                $this->error('Password validation failed', ['password' => $passwordErrors]);
                return;
            }

            if ($this->auth->resetPassword($token, $password)) {
                $this->success([], 'Password reset successfully');
            } else {
                $this->error('Invalid or expired reset token');
            }
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    /**
     * Change password info
     */
    public function showChangePassword(): void
    {
        if (!$this->auth->check()) {
            $this->error('Authentication required', [], 401);
            return;
        }

        $this->success([
            'message' => 'Send POST request with current_password and new_password'
        ]);
    }

    /**
     * Handle password change - API
     */
    public function changePassword(): void
    {
        if (!$this->auth->check()) {
            $this->error('Authentication required', [], 401);
            return;
        }

        try {
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:8',
                'new_password_confirmation' => 'required|string|same:new_password'
            ]);

            if (!empty($errors)) {
                $this->error('Validation failed', $errors);
                return;
            }

            $currentPassword = $this->request->post('current_password');
            $newPassword = $this->request->post('new_password');

            if ($this->auth->changePassword($currentPassword, $newPassword)) {
                $this->success([], 'Password changed successfully');
            } else {
                $this->error('Current password is incorrect');
            }
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    /**
     * Show user profile - API
     */
    public function showProfile(): void
    {
        if (!$this->auth->check()) {
            $this->error('Authentication required', [], 401);
            return;
        }

        $user = $this->auth->user();
        $this->success([
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role->name ?? null,
                'created_at' => $user->created_at
            ]
        ]);
    }

    /**
     * Handle profile update - API
     */
    public function updateProfile(): void
    {
        if (!$this->auth->check()) {
            $this->error('Authentication required', [], 401);
            return;
        }

        try {
            $user = $this->auth->user();

            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'username' => 'required|string|max:50|unique:users,username,' . $user->id,
                'email' => 'required|email|max:100|unique:users,email,' . $user->id
            ]);

            if (!empty($errors)) {
                $this->error('Validation failed', $errors);
                return;
            }

            $user->username = $this->request->post('username');
            $user->email = $this->request->post('email');
            $user->save();

            $this->success([
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email
                ]
            ], 'Profile updated successfully');
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }
}
