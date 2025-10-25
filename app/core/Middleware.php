<?php

namespace App\Core;

/**
 * Base Middleware Class
 * Provides foundation for request middleware
 */
abstract class Middleware
{
    protected $container;
    protected $request;
    protected $session;

    public function __construct(Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
        $this->request = $this->container->get(Request::class);
        $this->session = $this->container->get(SessionManager::class);
    }

    /**
     * Handle the middleware
     */
    abstract public function handle(callable $next);

    /**
     * Redirect to a URL
     */
    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Return JSON response
     */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Check if request expects JSON
     */
    protected function expectsJson(): bool
    {
        return $this->request->header('Accept') === 'application/json' ||
               $this->request->header('Content-Type') === 'application/json' ||
               $this->request->isAjax();
    }
}