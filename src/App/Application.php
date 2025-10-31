<?php

declare(strict_types=1);

namespace App;

use App\Http\Kernel;
use App\Providers\AppServiceProvider;
use App\Providers\DatabaseServiceProvider;
use App\Providers\CacheServiceProvider;
use App\Providers\SessionServiceProvider;
use App\Providers\ViewServiceProvider;
use App\Providers\MailServiceProvider;
use App\Providers\QueueServiceProvider;
use App\Exceptions\Handler;
use Dotenv\Dotenv;

/**
 * Application Class
 * 
 * Main application class that bootstraps the entire application
 * and handles the request lifecycle.
 */
class Application
{
    private array $providers = [];
    private array $services = [];
    private ?Kernel $kernel = null;
    private ?Handler $exceptionHandler = null;

    public function __construct()
    {
        $this->loadEnvironment();
        $this->registerProviders();
        $this->bootProviders();
    }

    /**
     * Load environment variables
     */
    private function loadEnvironment(): void
    {
        if (file_exists(APP_ROOT . '/.env')) {
            $dotenv = Dotenv::createImmutable(APP_ROOT);
            $dotenv->safeLoad();
        }
    }

    /**
     * Register service providers
     */
    private function registerProviders(): void
    {
        $this->providers = [
            AppServiceProvider::class,
            DatabaseServiceProvider::class,
            CacheServiceProvider::class,
            SessionServiceProvider::class,
            ViewServiceProvider::class,
            MailServiceProvider::class,
            QueueServiceProvider::class,
        ];

        foreach ($this->providers as $provider) {
            $instance = new $provider($this);
            $instance->register();
        }
    }

    /**
     * Boot service providers
     */
    private function bootProviders(): void
    {
        foreach ($this->providers as $provider) {
            $instance = new $provider($this);
            if (method_exists($instance, 'boot')) {
                $instance->boot();
            }
        }
    }

    /**
     * Run the application
     */
    public function run(): void
    {
        try {
            $this->kernel = $this->make(Kernel::class);
            $this->exceptionHandler = $this->make(Handler::class);
            
            $response = $this->kernel->handle();
            $response->send();
        } catch (Throwable $e) {
            if ($this->exceptionHandler) {
                $this->exceptionHandler->handle($e);
            } else {
                throw $e;
            }
        }
    }

    /**
     * Register a service in the container
     */
    public function bind(string $abstract, $concrete = null): void
    {
        if ($concrete === null) {
            $concrete = $abstract;
        }

        $this->services[$abstract] = $concrete;
    }

    /**
     * Register a singleton service
     */
    public function singleton(string $abstract, $concrete = null): void
    {
        if ($concrete === null) {
            $concrete = $abstract;
        }

        $this->services[$abstract] = function () use ($concrete) {
            static $instance = null;
            if ($instance === null) {
                $instance = $this->build($concrete);
            }
            return $instance;
        };
    }

    /**
     * Make an instance from the container
     */
    public function make(string $abstract)
    {
        if (isset($this->services[$abstract])) {
            $concrete = $this->services[$abstract];
            
            if (is_callable($concrete)) {
                return $concrete();
            }
            
            return $this->build($concrete);
        }

        return $this->build($abstract);
    }

    /**
     * Build an instance of a class
     */
    private function build(string $concrete)
    {
        if (!class_exists($concrete)) {
            throw new \Exception("Class {$concrete} not found");
        }

        $reflection = new \ReflectionClass($concrete);
        
        if (!$reflection->isInstantiable()) {
            throw new \Exception("Class {$concrete} is not instantiable");
        }

        $constructor = $reflection->getConstructor();
        
        if ($constructor === null) {
            return new $concrete();
        }

        $parameters = $constructor->getParameters();
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();
            
            if ($type && !$type->isBuiltin()) {
                $dependencies[] = $this->make($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
            } else {
                throw new \Exception("Cannot resolve parameter {$parameter->getName()} for class {$concrete}");
            }
        }

        return $reflection->newInstanceArgs($dependencies);
    }

    /**
     * Get environment variable
     */
    public function env(string $key, $default = null)
    {
        return $_ENV[$key] ?? $default;
    }

    /**
     * Check if application is in debug mode
     */
    public function isDebug(): bool
    {
        return (bool) $this->env('APP_DEBUG', false);
    }

    /**
     * Get application environment
     */
    public function environment(): string
    {
        return $this->env('APP_ENV', 'production');
    }
}
