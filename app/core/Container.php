<?php

namespace App\Core;

use ReflectionClass;
use ReflectionParameter;
use Exception;

/**
 * Dependency Injection Container
 * Manages service registration and resolution with automatic dependency injection
 */
class Container
{
    private static $instance = null;
    private $bindings = [];
    private $instances = [];
    private $singletons = [];

    private function __construct() {}

    /**
     * Get container instance (Singleton pattern)
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Bind a service to the container
     */
    public function bind(string $abstract, $concrete = null, bool $singleton = false): void
    {
        if ($concrete === null) {
            $concrete = $abstract;
        }

        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'singleton' => $singleton
        ];

        if ($singleton) {
            $this->singletons[$abstract] = true;
        }
    }

    /**
     * Register a singleton service
     */
    public function singleton(string $abstract, $concrete = null): void
    {
        $this->bind($abstract, $concrete, true);
    }

    /**
     * Resolve a service from the container
     */
    public function resolve(string $abstract)
    {
        // Return existing singleton instance
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Get binding or use abstract as concrete
        $concrete = $this->bindings[$abstract]['concrete'] ?? $abstract;

        // Handle closure bindings
        if ($concrete instanceof \Closure) {
            $instance = $concrete($this);
        } else {
            $instance = $this->build($concrete);
        }

        // Store singleton instances
        if (isset($this->singletons[$abstract])) {
            $this->instances[$abstract] = $instance;
        }

        return $instance;
    }

    /**
     * Build a class instance with dependency injection
     */
    private function build(string $concrete)
    {
        try {
            $reflection = new ReflectionClass($concrete);
        } catch (\ReflectionException $e) {
            throw new Exception("Target class [{$concrete}] does not exist.");
        }

        if (!$reflection->isInstantiable()) {
            throw new Exception("Target [{$concrete}] is not instantiable.");
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return new $concrete;
        }

        $dependencies = $this->resolveDependencies($constructor->getParameters());

        return $reflection->newInstanceArgs($dependencies);
    }

    /**
     * Resolve constructor dependencies
     */
    private function resolveDependencies(array $parameters): array
    {
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $dependency = $this->resolveDependency($parameter);
            $dependencies[] = $dependency;
        }

        return $dependencies;
    }

    /**
     * Resolve a single dependency
     */
    private function resolveDependency(ReflectionParameter $parameter)
    {
        $type = $parameter->getType();

        if ($type === null) {
            if ($parameter->isDefaultValueAvailable()) {
                return $parameter->getDefaultValue();
            }
            throw new Exception("Cannot resolve dependency [{$parameter->getName()}]");
        }

        if ($type->isBuiltin()) {
            if ($parameter->isDefaultValueAvailable()) {
                return $parameter->getDefaultValue();
            }
            throw new Exception("Cannot resolve primitive dependency [{$parameter->getName()}]");
        }

        $typeName = $type->getName();
        
        // Prevent circular dependency with Container itself
        if ($typeName === self::class) {
            return $this;
        }

        return $this->resolve($typeName);
    }

    /**
     * Get a service from the container (alias for resolve)
     */
    public function get(string $abstract)
    {
        return $this->resolve($abstract);
    }

    /**
     * Check if a service is bound
     */
    public function bound(string $abstract): bool
    {
        return isset($this->bindings[$abstract]);
    }

    /**
     * Get all bindings
     */
    public function getBindings(): array
    {
        return $this->bindings;
    }
}