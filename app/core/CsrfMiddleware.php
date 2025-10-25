<?php

namespace App\Core;

/**
 * CSRF Protection Middleware
 * Validates CSRF tokens for state-changing requests
 */
class CsrfMiddleware extends Middleware
{
    /**
     * Handle CSRF token validation
     */
    public function handle(callable $next)
    {
        $method = $this->request->getMethod();
        
        // Only validate CSRF for state-changing methods
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $token = $this->request->post('csrf_token') ?? 
                    $this->request->header('X-CSRF-TOKEN') ?? 
                    $this->request->header('X-Requested-With');

            if (!$this->session->verifyCsrfToken($token)) {
                if ($this->expectsJson()) {
                    $this->json([
                        'success' => false,
                        'error' => [
                            'code' => 'CSRF_TOKEN_MISMATCH',
                            'message' => 'Invalid security token'
                        ]
                    ], 419);
                }

                $this->session->flash('error', 'Invalid security token. Please try again.');
                $this->redirect($this->request->header('Referer') ?? '/');
            }
        }

        return $next();
    }
}