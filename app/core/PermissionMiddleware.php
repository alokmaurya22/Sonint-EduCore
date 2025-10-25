<?php

namespace App\Core;

use App\Core\Auth;
use App\Core\Authorization;

/**
 * Permission-based Authorization Middleware
 * Ensures user has required permissions to access protected routes
 */
class PermissionMiddleware extends Middleware
{
    private $auth;
    private $authorization;
    private $requiredPermissions;
    private $requireAll;

    public function __construct(Container $container = null, array $requiredPermissions = [], bool $requireAll = false)
    {
        parent::__construct($container);
        $this->auth = $this->container->get(Auth::class);
        $this->requiredPermissions = $requiredPermissions;
        $this->requireAll = $requireAll;
    }

    /**
     * Handle permission-based authorization
     */
    public function handle(callable $next)
    {
        // First check if user is authenticated
        if (!$this->auth->check()) {
            $this->session->set('intended_url', $this->request->getUri());

            if ($this->expectsJson()) {
                $this->json([
                    'success' => false,
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Authentication required'
                    ]
                ], 401);
            }

            $this->redirect('/login');
        }

        // Initialize authorization service
        $this->authorization = new Authorization($this->auth->user());

        // Check permissions
        if (!empty($this->requiredPermissions)) {
            $hasAccess = $this->requireAll 
                ? $this->authorization->hasAllPermissions($this->requiredPermissions)
                : $this->authorization->hasAnyPermission($this->requiredPermissions);

            if (!$hasAccess) {
                $this->handleUnauthorized();
            }
        }

        return $next();
    }

    /**
     * Set required permissions
     */
    public function setRequiredPermissions(array $permissions, bool $requireAll = false): self
    {
        $this->requiredPermissions = $permissions;
        $this->requireAll = $requireAll;
        return $this;
    }

    /**
     * Handle unauthorized access
     */
    private function handleUnauthorized(): void
    {
        if ($this->expectsJson()) {
            $this->json([
                'success' => false,
                'error' => [
                    'code' => 'INSUFFICIENT_PERMISSIONS',
                    'message' => 'You do not have the required permissions to access this resource'
                ]
            ], 403);
        }

        // Redirect to appropriate dashboard or show error
        $this->session->flash('error', 'You do not have the required permissions to access this page.');
        $this->redirectToDashboard();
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