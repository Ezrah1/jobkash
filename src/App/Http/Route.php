<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Route Class
 * 
 * Represents a single route with its handler, middleware,
 * and parameter matching capabilities.
 */
class Route
{
    private array $methods;
    private string $path;
    private $handler;
    private array $middleware;
    private array $parameters = [];

    public function __construct(array $methods, string $path, $handler, array $middleware = [])
    {
        $this->methods = $methods;
        $this->path = $path;
        $this->handler = $handler;
        $this->middleware = $middleware;
    }

    /**
     * Check if route matches the given path
     */
    public function matches(string $path): bool
    {
        $pattern = $this->convertToRegex($this->path);
        return preg_match($pattern, $path, $this->parameters) === 1;
    }

    /**
     * Get route parameters
     */
    public function getParameters(string $path): array
    {
        $pattern = $this->convertToRegex($this->path);
        preg_match($pattern, $path, $matches);
        
        // Remove the full match and return only named parameters
        array_shift($matches);
        return $matches;
    }

    /**
     * Get route handler
     */
    public function getHandler()
    {
        return $this->handler;
    }

    /**
     * Get route middleware
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Add middleware to route
     */
    public function middleware(array $middleware): self
    {
        $this->middleware = array_merge($this->middleware, $middleware);
        return $this;
    }

    /**
     * Get route path
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Get route methods
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    /**
     * Convert route path to regex pattern
     */
    private function convertToRegex(string $path): string
    {
        // Escape forward slashes
        $pattern = str_replace('/', '\/', $path);
        
        // Convert route parameters to regex groups
        $pattern = preg_replace('/\{([^}]+)\}/', '([^\/]+)', $pattern);
        
        // Add start and end anchors
        return '/^' . $pattern . '$/';
    }
}
