<?php

namespace App\Core;

use App\Core\Authorization;
use Exception;

/**
 * Authorizes Requests Trait
 * Provides authorization helper methods for controllers
 */
trait AuthorizesRequests
{
    /**
     * Get authorization instance
     */
    protected function getAuthorization(): Authorization
    {
        $auth = $this->container->get(Auth::class);
        return new Authorization($auth->user());
    }

    /**
     * Authorize a given action for the current user
     */
    protected function authorize(string $ability, $resource = null): void
    {
        $authorization = $this->getAuthorization();

        if (is_string($resource)) {
            // Simple permission check
            if (!$authorization->hasPermission($ability)) {
                $this->handleUnauthorized();
            }
        } else {
            // Resource-based permission check
            if (!$authorization->can($ability, $resource)) {
                $this->handleUnauthorized();
            }
        }
    }

    /**
     * Check if user has specific role
     */
    protected function authorizeRole(string $role): void
    {
        $authorization = $this->getAuthorization();

        if (!$authorization->hasRole($role)) {
            $this->handleUnauthorized();
        }
    }

    /**
     * Check if user has any of the specified roles
     */
    protected function authorizeAnyRole(array $roles): void
    {
        $authorization = $this->getAuthorization();

        if (!$authorization->hasAnyRole($roles)) {
            $this->handleUnauthorized();
        }
    }

    /**
     * Check if user has specific permission
     */
    protected function authorizePermission(string $permission): void
    {
        $authorization = $this->getAuthorization();

        if (!$authorization->hasPermission($permission)) {
            $this->handleUnauthorized();
        }
    }

    /**
     * Check if user has any of the specified permissions
     */
    protected function authorizeAnyPermission(array $permissions): void
    {
        $authorization = $this->getAuthorization();

        if (!$authorization->hasAnyPermission($permissions)) {
            $this->handleUnauthorized();
        }
    }

    /**
     * Check if user has all specified permissions
     */
    protected function authorizeAllPermissions(array $permissions): void
    {
        $authorization = $this->getAuthorization();

        if (!$authorization->hasAllPermissions($permissions)) {
            $this->handleUnauthorized();
        }
    }

    /**
     * Check if user can access specific module
     */
    protected function authorizeModule(string $module): void
    {
        $authorization = $this->getAuthorization();

        if (!$authorization->canAccessModule($module)) {
            $this->handleUnauthorized();
        }
    }

    /**
     * Check if user belongs to same school as resource
     */
    protected function authorizeSameSchool(int $resourceSchoolId): void
    {
        $authorization = $this->getAuthorization();

        if (!$authorization->sameSchool($resourceSchoolId)) {
            $this->handleUnauthorized('You can only access resources from your own school.');
        }
    }

    /**
     * Get current user's school ID
     */
    protected function getSchoolId(): ?int
    {
        $authorization = $this->getAuthorization();
        return $authorization->getSchoolId();
    }

    /**
     * Check if current user is admin
     */
    protected function isAdmin(): bool
    {
        $authorization = $this->getAuthorization();
        return $authorization->isAdmin();
    }

    /**
     * Check if current user is teacher
     */
    protected function isTeacher(): bool
    {
        $authorization = $this->getAuthorization();
        return $authorization->isTeacher();
    }

    /**
     * Check if current user is parent
     */
    protected function isParent(): bool
    {
        $authorization = $this->getAuthorization();
        return $authorization->isParent();
    }

    /**
     * Check if current user is student
     */
    protected function isStudent(): bool
    {
        $authorization = $this->getAuthorization();
        return $authorization->isStudent();
    }

    /**
     * Handle unauthorized access
     */
    protected function handleUnauthorized(string $message = 'You do not have permission to perform this action.'): void
    {
        if ($this->request->expectsJson()) {
            $this->json([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => $message
                ]
            ], 403);
        }

        $this->session->flash('error', $message);
        $this->redirectToDashboard();
    }

    /**
     * Redirect to appropriate dashboard
     */
    protected function redirectToDashboard(): void
    {
        $auth = $this->container->get(Auth::class);
        $user = $auth->user();
        
        if (!$user) {
            $this->redirect('/login');
            return;
        }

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