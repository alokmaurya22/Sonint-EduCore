<?php

namespace App\Core;

/**
 * PSR-4 Autoloader for Sonint EduCore
 * Handles automatic class loading based on namespace and file structure
 */
class Autoloader
{
    private static $namespaces = [];
    private static $registered = false;

    /**
     * Register the autoloader
     */
    public static function register(): void
    {
        if (!self::$registered) {
            spl_autoload_register([self::class, 'load']);
            self::$registered = true;
            
            // Register default namespaces
            self::addNamespace('App\\', __DIR__ . '/../');
        }
    }

    /**
     * Add a namespace mapping
     */
    public static function addNamespace(string $namespace, string $path): void
    {
        $namespace = trim($namespace, '\\') . '\\';
        $path = rtrim($path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        
        if (!isset(self::$namespaces[$namespace])) {
            self::$namespaces[$namespace] = [];
        }
        
        self::$namespaces[$namespace][] = $path;
    }

    /**
     * Load a class file
     */
    public static function load(string $className): bool
    {
        $className = ltrim($className, '\\');
        
        foreach (self::$namespaces as $namespace => $paths) {
            if (strpos($className, $namespace) === 0) {
                $relativeClass = substr($className, strlen($namespace));
                $file = str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';
                
                foreach ($paths as $path) {
                    $fullPath = $path . $file;
                    if (file_exists($fullPath)) {
                        require_once $fullPath;
                        return true;
                    }
                }
            }
        }
        
        return false;
    }
}