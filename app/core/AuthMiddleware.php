<?php

namespace App\Core;

use App\Core\Auth;

/**
 * Authentication Middleware
 * Ensures user is authenticated before accessing protected routes
 */
class AuthMiddleware extends Middleware
{
    private $auth;

    public function __construct(Container $container = null)
    {
        parent::__construct($container);
        $this->auth = $this->container->get(Auth::class);
    }

    /**
     * Handle authentication check
     */
    public function handle(callable $next)
    {
        if (!$this->auth->check()) {
            // Store intended URL for redirect after login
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

        return $next();
    }
}