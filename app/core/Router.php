<?php

namespace App\Core;

use App\Core\Container;
use Exception;

/**
 * Router class for handling HTTP requests and routing
 * Supports middleware, parameter extraction, and RESTful routing
 */
class Router
{
    private $routes = [];
    private $middlewares = [];
    private $groupMiddlewares = [];
    private $groupPrefix = '';
    private $container;

    public function __construct(Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    /**
     * Add a GET route
     */
    public function get(string $uri, $action, array $middleware = []): void
    {
        $this->addRoute('GET', $uri, $action, $middleware);
    }

    /**
     * Add a POST route
     */
    public function post(string $uri, $action, array $middleware = []): void
    {
        $this->addRoute('POST', $uri, $action, $middleware);
    }

    /**
     * Add a PUT route
     */
    public function put(string $uri, $action, array $middleware = []): void
    {
        $this->addRoute('PUT', $uri, $action, $middleware);
    }

    /**
     * Add a DELETE route
     */
    public function delete(string $uri, $action, array $middleware = []): void
    {
        $this->addRoute('DELETE', $uri, $action, $middleware);
    }

    /**
     * Add a route with any HTTP method
     */
    public function addRoute(string $method, string $uri, $action, array $middleware = []): void
    {
        $uri = $this->groupPrefix . '/' . trim($uri, '/');
        $uri = '/' . trim($uri, '/');
        
        $this->routes[] = [
            'method' => strtoupper($method),
            'uri' => $uri,
            'action' => $action,
            'middleware' => array_merge($this->groupMiddlewares, $middleware)
        ];
    }

    /**
     * Group routes with common middleware and prefix
     */
    public function group(array $attributes, callable $callback): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddlewares = $this->groupMiddlewares;

        if (isset($attributes['prefix'])) {
            $this->groupPrefix = $previousPrefix . '/' . trim($attributes['prefix'], '/');
        }

        if (isset($attributes['middleware'])) {
            $this->groupMiddlewares = array_merge(
                $previousMiddlewares,
                is_array($attributes['middleware']) ? $attributes['middleware'] : [$attributes['middleware']]
            );
        }

        $callback($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddlewares = $previousMiddlewares;
    }

    /**
     * Register global middleware
     */
    public function middleware(string $name, string $class): void
    {
        $this->middlewares[$name] = $class;
    }

    /**
     * Dispatch the current request
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        
        // Get the script directory to handle subdirectory installations
        $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
        $scriptDir = $scriptDir !== '/' ? $scriptDir : '';
        
        // Remove the script directory from the URI if present
        if ($scriptDir !== '' && strpos($requestUri, $scriptDir) === 0) {
            $uri = substr($requestUri, strlen($scriptDir));
        } else {
            $uri = $requestUri;
        }
        
        // Ensure URI starts with /
        if ($uri === '') {
            $uri = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $this->matchUri($route['uri'], $uri, $params)) {
                $this->runMiddlewares($route['middleware']);
                $this->callAction($route['action'], $params);
                return;
            }
        }

        $this->handleNotFound();
    }

    /**
     * Match URI pattern with actual URI
     */
    private function matchUri(string $pattern, string $uri, &$params = []): bool
    {
        $params = [];
        
        // Convert route pattern to regex
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $pattern);
        $pattern = '#^' . $pattern . '$#';

        if (preg_match($pattern, $uri, $matches)) {
            array_shift($matches); // Remove full match
            $params = $matches;
            return true;
        }

        return false;
    }

    /**
     * Run middleware stack
     */
    private function runMiddlewares(array $middlewares): void
    {
        foreach ($middlewares as $middleware) {
            if (isset($this->middlewares[$middleware])) {
                $middlewareClass = $this->middlewares[$middleware];
                $instance = $this->container->resolve($middlewareClass);
                
                if (method_exists($instance, 'handle')) {
                    $instance->handle(function() {
                        // Continue to next middleware or route action
                        return true;
                    });
                }
            } elseif (class_exists($middleware)) {
                // Direct middleware class
                $instance = $this->container->resolve($middleware);
                if (method_exists($instance, 'handle')) {
                    $instance->handle(function() {
                        return true;
                    });
                }
            }
        }
    }

    /**
     * Call the route action
     */
    private function callAction($action, array $params = []): void
    {
        if (is_string($action)) {
            // Handle "Controller@method" format
            if (strpos($action, '@') !== false) {
                [$controller, $method] = explode('@', $action);
                $controllerInstance = $this->container->resolve($controller);
                call_user_func_array([$controllerInstance, $method], $params);
            } else {
                // Handle function name
                call_user_func_array($action, $params);
            }
        } elseif (is_callable($action)) {
            // Handle closure
            call_user_func_array($action, $params);
        } else {
            throw new Exception("Invalid route action");
        }
    }

    /**
     * Handle 404 Not Found
     */
    private function handleNotFound(): void
    {
        http_response_code(404);
        echo "404 - Page Not Found";
    }

    /**
     * Get all registered routes
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}