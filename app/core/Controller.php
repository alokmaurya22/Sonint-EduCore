<?php

namespace App\Core;

/**
 * Base Controller class
 * Provides common functionality for all controllers in the application
 */
abstract class Controller
{
    protected $container;
    protected $view;
    protected $request;
    protected $session;

    public function __construct(Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
        $this->view = $this->container->resolve(View::class);
        $this->request = $this->container->resolve(Request::class);
        $this->session = $this->container->resolve(SessionManager::class);
    }

    /**
     * Render a view with data (redirects to JSON for API)
     */
    protected function render(string $template, array $data = []): void
    {
        // API-only: return JSON instead of views
        $this->success($data);
    }

    /**
     * Render a view template (alias for render)
     */
    protected function view(string $template, array $data = []): void
    {
        // API-only: return JSON instead of views
        $this->success($data);
    }

    /**
     * Return JSON response
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Return success JSON response
     */
    protected function success(array $data = [], string $message = 'Success'): void
    {
        $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }

    /**
     * Return error JSON response
     */
    protected function error(string $message, array $errors = [], int $statusCode = 400): void
    {
        $this->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], $statusCode);
    }

    /**
     * Redirect to another URL
     */
    protected function redirect(string $url, int $statusCode = 302): void
    {
        http_response_code($statusCode);
        header("Location: {$url}");
        exit;
    }

    /**
     * Get request input
     */
    protected function input(string $key = null, $default = null)
    {
        return $this->request->input($key, $default);
    }

    /**
     * Validate request input
     */
    protected function validate(array $rules): array
    {
        return $this->request->validate($rules);
    }

    /**
     * Check if request is AJAX
     */
    protected function isAjax(): bool
    {
        return $this->request->isAjax();
    }

    /**
     * Get authenticated user
     */
    protected function user()
    {
        $auth = $this->container->get(Auth::class);
        return $auth->user();
    }

    /**
     * Check if user is authenticated
     */
    protected function isAuthenticated(): bool
    {
        $auth = $this->container->get(Auth::class);
        return $auth->check();
    }

    /**
     * Require authentication
     */
    protected function requireAuth(): void
    {
        if (!$this->isAuthenticated()) {
            if ($this->isAjax()) {
                $this->error('Authentication required', [], 401);
            } else {
                $this->redirect('/login');
            }
        }
    }

    /**
     * Check user role
     */
    protected function hasRole(string $role): bool
    {
        $auth = $this->container->get(Auth::class);
        return $auth->hasRole($role);
    }

    /**
     * Require specific role
     */
    protected function requireRole(string $role): void
    {
        $this->requireAuth();
        
        if (!$this->hasRole($role)) {
            if ($this->isAjax()) {
                $this->error('Insufficient permissions', [], 403);
            } else {
                $this->redirect('/unauthorized');
            }
        }
    }
}