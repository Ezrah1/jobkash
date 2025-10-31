<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Controllers\Controller;
use App\Exceptions\HttpException;

/**
 * Router Class
 * 
 * Handles URL routing and controller dispatching.
 * Supports route groups, middleware, and parameter binding.
 */
class Router
{
    private array $routes = [];
    private array $groupStack = [];
    private array $middleware = [];

    /**
     * Add GET route
     */
    public function get(string $path, $handler): Route
    {
        return $this->addRoute('GET', $path, $handler);
    }

    /**
     * Add POST route
     */
    public function post(string $path, $handler): Route
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * Add PUT route
     */
    public function put(string $path, $handler): Route
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Add DELETE route
     */
    public function delete(string $path, $handler): Route
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Add PATCH route
     */
    public function patch(string $path, $handler): Route
    {
        return $this->addRoute('PATCH', $path, $handler);
    }

    /**
     * Add route for any HTTP method
     */
    public function any(string $path, $handler): Route
    {
        return $this->addRoute(['GET', 'POST', 'PUT', 'DELETE', 'PATCH'], $path, $handler);
    }

    /**
     * Create route group
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    /**
     * Add route with middleware
     */
    public function middleware(array $middleware): self
    {
        $this->middleware = array_merge($this->middleware, $middleware);
        return $this;
    }

    /**
     * Add route with prefix
     */
    public function prefix(string $prefix): self
    {
        $this->groupStack[] = ['prefix' => $prefix];
        return $this;
    }

    /**
     * Add route
     */
    private function addRoute($methods, string $path, $handler): Route
    {
        if (!is_array($methods)) {
            $methods = [$methods];
        }

        // Apply group attributes
        $attributes = $this->getGroupAttributes();
        $path = $this->applyGroupPrefix($path, $attributes);
        $middleware = array_merge($this->middleware, $attributes['middleware'] ?? []);

        $route = new Route($methods, $path, $handler, $middleware);
        
        foreach ($methods as $method) {
            $this->routes[$method][] = $route;
        }

        return $route;
    }

    /**
     * Dispatch request to appropriate route
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $path = $request->path();

        if (!isset($this->routes[$method])) {
            throw new HttpException('Method not allowed', 405);
        }

        foreach ($this->routes[$method] as $route) {
            if ($route->matches($path)) {
                return $this->runRoute($route, $request);
            }
        }

        throw new HttpException('Not found', 404);
    }

    /**
     * Run route handler
     */
    private function runRoute(Route $route, Request $request): Response
    {
        $handler = $route->getHandler();
        $parameters = $route->getParameters($request->path());

        // Apply route middleware
        $response = $this->applyRouteMiddleware($route, $request);
        if ($response instanceof Response) {
            return $response;
        }

        // Execute route handler
        if (is_string($handler)) {
            // Controller@method format
            [$controller, $method] = explode('@', $handler);
            $controller = $this->resolveController($controller);
            $response = $controller->$method($request, ...$parameters);
        } elseif (is_callable($handler)) {
            // Closure
            $response = $handler($request, ...$parameters);
        } else {
            throw new HttpException('Invalid route handler', 500);
        }

        // Ensure response is a Response object
        if (!$response instanceof Response) {
            $response = new Response($response);
        }

        return $response;
    }

    /**
     * Apply route middleware
     */
    private function applyRouteMiddleware(Route $route, Request $request): ?Response
    {
        $middleware = $route->getMiddleware();
        
        if (empty($middleware)) {
            return null;
        }

        $index = 0;
        $next = function (Request $request) use (&$middleware, &$index, &$next): Response {
            if ($index >= count($middleware)) {
                throw new \Exception('Continue to route handler');
            }

            $middlewareClass = $middleware[$index++];
            $middlewareInstance = new $middlewareClass();

            return $middlewareInstance->handle($request, $next);
        };

        try {
            return $next($request);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'Continue to route handler') {
                return null;
            }
            throw $e;
        }
    }

    /**
     * Resolve controller instance
     */
    private function resolveController(string $controller): Controller
    {
        $controllerClass = "App\\Http\\Controllers\\{$controller}";
        
        if (!class_exists($controllerClass)) {
            throw new HttpException("Controller {$controller} not found", 500);
        }

        return new $controllerClass();
    }

    /**
     * Get group attributes
     */
    private function getGroupAttributes(): array
    {
        $attributes = [];
        
        foreach ($this->groupStack as $group) {
            $attributes = array_merge($attributes, $group);
        }

        return $attributes;
    }

    /**
     * Apply group prefix to path
     */
    private function applyGroupPrefix(string $path, array $attributes): string
    {
        if (isset($attributes['prefix'])) {
            $prefix = trim($attributes['prefix'], '/');
            $path = trim($path, '/');
            return '/' . ($prefix ? $prefix . '/' . $path : $path);
        }

        return $path;
    }

    /**
     * Get all routes
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
