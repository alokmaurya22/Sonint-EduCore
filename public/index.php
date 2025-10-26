<?php

/**
 * Sonint EduCore - Smart School ERP System
 * Main entry point for the application
 */

// Session will be started by SessionManager

// Define application constants
define('APP_ROOT', dirname(__DIR__));
define('APP_PATH', APP_ROOT . '/app');
define('PUBLIC_PATH', __DIR__);

// Load environment variables if .env file exists
if (file_exists(APP_ROOT . '/.env')) {
    $lines = file(APP_ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Include autoloader
require_once APP_PATH . '/core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Container;
use App\Core\Router;
use App\Core\Database;
use App\Core\View;
use App\Core\Request;
use App\Core\SessionManager;
use App\Core\Auth;

// Register autoloader
Autoloader::register();

try {
    // Get container instance
    $container = Container::getInstance();
    
    // Register core services
    $container->singleton(Database::class);
    $container->singleton(View::class);
    $container->singleton(Request::class);
    $container->singleton(SessionManager::class);
    $container->singleton(Auth::class);
    
    // Start session
    $sessionManager = $container->resolve(SessionManager::class);
    $sessionManager->start();
    
    // Register services that need Container dependency
    $container->singleton(Router::class, function($container) {
        return new Router($container);
    });
    
    // Get router instance
    $router = $container->resolve(Router::class);
    
    // Load routes
    require_once APP_PATH . '/config/routes.php';
    
    // Dispatch request
    $router->dispatch();
    
} catch (Exception $e) {
    // Handle errors
    http_response_code(500);
    
    if ($_ENV['APP_DEBUG'] ?? false) {
        echo "<h1>Application Error</h1>";
        echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
        echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    } else {
        echo "<h1>500 - Internal Server Error</h1>";
        echo "<p>Something went wrong. Please try again later.</p>";
    }
}