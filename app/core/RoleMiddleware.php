<?php

namespace App\Core;

use App\Core\Auth;
use App\Core\Authorization;

/**
 * Role-based Authorization Middleware
 * Ensures user has required role to access protected routes
 */
class RoleMiddleware extends Middleware
{
    private $auth;
    private $authorization;
    private $requiredRoles;
    private $requiredPermissions;

    public function __construct(Container $container = null, array $requiredRoles = [], array $requiredPermissions = [])
    {
        parent::__construct($container);
        $this->auth = $this->container->get(Auth::class);
        $this->requiredRoles = $requiredRoles;
        $this->requiredPermissions = $requiredPermissions;
    }

    /**
     * Handle role-based authorization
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

        // Check role-based access
        if (!empty($this->requiredRoles)) {
            if (!$this->authorization->hasAnyRole($this->requiredRoles)) {
                $this->handleUnauthorized('Insufficient role permissions');
            }
        }

        // Check permission-based access
        if (!empty($this->requiredPermissions)) {
            if (!$this->authorization->hasAnyPermission($this->requiredPermissions)) {
                $this->handleUnauthorized('Insufficient permissions');
            }
        }

        return $next();
    }

    /**
     * Set required roles
     */
    public function setRequiredRoles(array $roles): self
    {
        $this->requiredRoles = $roles;
        return $this;
    }

    /**
     * Set required permissions
     */
    public function setRequiredPermissions(array $permissions): self
    {
        $this->requiredPermissions = $permissions;
        return $this;
    }

    /**
     * Handle unauthorized access
     */
    private function handleUnauthorized(string $message): void
    {
        if ($this->expectsJson()) {
            $this->json([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => $message
                ]
            ], 403);
        }

        // Redirect to appropriate dashboard or show error
        $this->session->flash('error', 'You do not have permission to access this page.');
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