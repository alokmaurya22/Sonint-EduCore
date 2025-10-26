<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Models\User;
use Exception;
/**

 * Authentication Controller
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
     * Show login form
     */
    public function showLogin(): void
    {
        // Redirect if already authenticated
        if ($this->auth->check()) {
            $this->redirectToDashboard();
            return;
        }

        $this->view('auth/login', [
            'title' => 'Login - Sonint EduCore',
            'csrf_token' => $this->session->getCsrfToken()
        ]);
    }

    /**
     * Handle login attempt
     */
    public function login(): void
    {
        try {
            // Validate CSRF token
            if (!$this->session->verifyCsrfToken($this->request->post('csrf_token', ''))) {
                throw new Exception('Invalid security token. Please try again.');
            }

            // Validate input
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'identifier' => 'required|string|max:100',
                'password' => 'required|string|min:1',
                'remember' => 'boolean'
            ]);

            if (!empty($errors)) {
                $this->session->flash('errors', $errors);
                $this->session->flash('old_input', $this->request->except(['password', 'csrf_token']));
                $this->redirect('/login');
                return;
            }

            $identifier = $this->request->post('identifier');
            $password = $this->request->post('password');
            $remember = $this->request->post('remember', false);

            // Attempt authentication
            if ($this->auth->attempt($identifier, $password, $remember)) {
                // Successful login
                $this->session->flash('success', 'Welcome back, ' . $this->auth->user()->username . '!');
                
                // Redirect to intended page or dashboard
                $intended = $this->session->get('intended_url', '/dashboard');
                $this->session->remove('intended_url');
                $this->redirect($intended);
            } else {
                // Failed login
                $this->session->flash('error', 'Invalid credentials. Please check your email/username and password.');
                $this->session->flash('old_input', $this->request->except(['password', 'csrf_token']));
                $this->redirect('/login');
            }

        } catch (Exception $e) {
            $this->session->flash('error', $e->getMessage());
            $this->session->flash('old_input', $this->request->except(['password', 'csrf_token']));
            $this->redirect('/login');
        }
    }

    /**
     * Handle logout
     */
    public function logout(): void
    {
        $this->auth->logout();
        $this->session->flash('success', 'You have been logged out successfully.');
        $this->redirect('/login');
    }

    /**
     * Show forgot password form
     */
    public function showForgotPassword(): void
    {
        $this->view('auth/forgot-password', [
            'title' => 'Forgot Password - Sonint EduCore',
            'csrf_token' => $this->session->getCsrfToken()
        ]);
    }

    /**
     * Handle forgot password request
     */
    public function forgotPassword(): void
    {
        try {
            // Validate CSRF token
            if (!$this->session->verifyCsrfToken($this->request->post('csrf_token', ''))) {
                throw new Exception('Invalid security token. Please try again.');
            }

            // Validate input
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'email' => 'required|email|max:100'
            ]);

            if (!empty($errors)) {
                $this->session->flash('errors', $errors);
                $this->redirect('/forgot-password');
                return;
            }

            $email = $this->request->post('email');
            $token = $this->auth->generatePasswordResetToken($email);

            if ($token) {
                // In a real application, you would send this via email
                // For now, we'll just show it in the session flash
                $resetUrl = $this->request->getBaseUrl() . '/reset-password?token=' . $token;
                
                $this->session->flash('success', 
                    'Password reset instructions have been sent to your email. ' .
                    'Reset URL: ' . $resetUrl
                );
            } else {
                $this->session->flash('error', 'No account found with that email address.');
            }

            $this->redirect('/forgot-password');

        } catch (Exception $e) {
            $this->session->flash('error', $e->getMessage());
            $this->redirect('/forgot-password');
        }
    }

    /**
     * Show reset password form
     */
    public function showResetPassword(): void
    {
        $token = $this->request->get('token');
        
        if (!$token) {
            $this->session->flash('error', 'Invalid reset token.');
            $this->redirect('/forgot-password');
            return;
        }

        $this->view('auth/reset-password', [
            'title' => 'Reset Password - Sonint EduCore',
            'token' => $token,
            'csrf_token' => $this->session->getCsrfToken()
        ]);
    }

    /**
     * Handle password reset
     */
    public function resetPassword(): void
    {
        try {
            // Validate CSRF token
            if (!$this->session->verifyCsrfToken($this->request->post('csrf_token', ''))) {
                throw new Exception('Invalid security token. Please try again.');
            }

            // Validate input
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'token' => 'required|string',
                'password' => 'required|string|min:8',
                'password_confirmation' => 'required|string|same:password'
            ]);

            if (!empty($errors)) {
                $this->session->flash('errors', $errors);
                $this->redirect('/reset-password?token=' . $this->request->post('token'));
                return;
            }

            $token = $this->request->post('token');
            $password = $this->request->post('password');

            // Validate password strength
            $passwordErrors = $this->auth->validatePassword($password);
            if (!empty($passwordErrors)) {
                $this->session->flash('errors', ['password' => $passwordErrors]);
                $this->redirect('/reset-password?token=' . $token);
                return;
            }

            // Reset password
            if ($this->auth->resetPassword($token, $password)) {
                $this->session->flash('success', 'Your password has been reset successfully. You can now log in with your new password.');
                $this->redirect('/login');
            } else {
                $this->session->flash('error', 'Invalid or expired reset token. Please request a new password reset.');
                $this->redirect('/forgot-password');
            }

        } catch (Exception $e) {
            $this->session->flash('error', $e->getMessage());
            $this->redirect('/reset-password?token=' . $this->request->post('token', ''));
        }
    }

    /**
     * Show change password form
     */
    public function showChangePassword(): void
    {
        // Require authentication
        if (!$this->auth->check()) {
            $this->session->set('intended_url', '/change-password');
            $this->redirect('/login');
            return;
        }

        $this->view('auth/change-password', [
            'title' => 'Change Password - Sonint EduCore',
            'user' => $this->auth->user(),
            'csrf_token' => $this->session->getCsrfToken()
        ]);
    }

    /**
     * Handle password change
     */
    public function changePassword(): void
    {
        // Require authentication
        if (!$this->auth->check()) {
            $this->redirect('/login');
            return;
        }

        try {
            // Validate CSRF token
            if (!$this->session->verifyCsrfToken($this->request->post('csrf_token', ''))) {
                throw new Exception('Invalid security token. Please try again.');
            }

            // Validate input
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:8',
                'new_password_confirmation' => 'required|string|same:new_password'
            ]);

            if (!empty($errors)) {
                $this->session->flash('errors', $errors);
                $this->redirect('/change-password');
                return;
            }

            $currentPassword = $this->request->post('current_password');
            $newPassword = $this->request->post('new_password');

            // Change password
            if ($this->auth->changePassword($currentPassword, $newPassword)) {
                $this->session->flash('success', 'Your password has been changed successfully.');
                $this->redirect('/dashboard');
            } else {
                $this->session->flash('error', 'Current password is incorrect.');
                $this->redirect('/change-password');
            }

        } catch (Exception $e) {
            $this->session->flash('error', $e->getMessage());
            $this->redirect('/change-password');
        }
    }

    /**
     * Show user profile
     */
    public function showProfile(): void
    {
        // Require authentication
        if (!$this->auth->check()) {
            $this->session->set('intended_url', '/profile');
            $this->redirect('/login');
            return;
        }

        $this->view('auth/profile', [
            'title' => 'Profile - Sonint EduCore',
            'user' => $this->auth->user(),
            'csrf_token' => $this->session->getCsrfToken()
        ]);
    }

    /**
     * Handle profile update
     */
    public function updateProfile(): void
    {
        // Require authentication
        if (!$this->auth->check()) {
            $this->redirect('/login');
            return;
        }

        try {
            // Validate CSRF token
            if (!$this->session->verifyCsrfToken($this->request->post('csrf_token', ''))) {
                throw new Exception('Invalid security token. Please try again.');
            }

            $user = $this->auth->user();

            // Validate input
            $validator = new Validator($this->request->all());
            $errors = $validator->validate([
                'username' => 'required|string|max:50|unique:users,username,' . $user->id,
                'email' => 'required|email|max:100|unique:users,email,' . $user->id
            ]);

            if (!empty($errors)) {
                $this->session->flash('errors', $errors);
                $this->redirect('/profile');
                return;
            }

            // Update user
            $user->username = $this->request->post('username');
            $user->email = $this->request->post('email');
            $user->save();

            $this->session->flash('success', 'Profile updated successfully.');
            $this->redirect('/profile');

        } catch (Exception $e) {
            $this->session->flash('error', $e->getMessage());
            $this->redirect('/profile');
        }
    }

    /**
     * Redirect to appropriate dashboard based on user role
     */
    private function redirectToDashboard(): void
    {
        $user = $this->auth->user();
        
        switch ($user->role) {
            case 'admin':
                $this->redirect('/admin/dashboard');
                break;
            case 'teacher':
                $this->redirect('/teacher/dashboard');
                break;
            case 'parent':
                $this->redirect('/parent/dashboard');
                break;
            case 'student':
                $this->redirect('/student/dashboard');
                break;
            default:
                $this->redirect('/dashboard');
        }
    }
}