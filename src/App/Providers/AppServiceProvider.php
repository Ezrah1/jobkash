<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application;
use App\Services\DatabaseService;
use App\Services\ViewService;
use App\Services\ValidationService;
use App\Services\JobService;
use App\Services\CompanyService;
use App\Services\CategoryService;
use App\Repositories\JobRepository;
use App\Repositories\CompanyRepository;
use App\Repositories\CategoryRepository;

/**
 * Application Service Provider
 * 
 * Registers core application services and dependencies.
 */
class AppServiceProvider
{
    private Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Register services
     */
    public function register(): void
    {
        // Register core services
        $this->app->singleton(DatabaseService::class);
        $this->app->singleton(ViewService::class);
        $this->app->singleton(ValidationService::class);

        // Register repositories
        $this->app->bind(JobRepository::class, function () {
            return new JobRepository($this->app->make(DatabaseService::class));
        });

        $this->app->bind(CompanyRepository::class, function () {
            return new CompanyRepository($this->app->make(DatabaseService::class));
        });

        $this->app->bind(CategoryRepository::class, function () {
            return new CategoryRepository($this->app->make(DatabaseService::class));
        });

        // Register services
        $this->app->bind(JobService::class, function () {
            return new JobService(
                $this->app->make(JobRepository::class),
                $this->app->make(CompanyRepository::class),
                $this->app->make(CategoryRepository::class)
            );
        });

        $this->app->bind(CompanyService::class, function () {
            return new CompanyService($this->app->make(CompanyRepository::class));
        });

        $this->app->bind(CategoryService::class, function () {
            return new CategoryService($this->app->make(CategoryRepository::class));
        });
    }

    /**
     * Boot services
     */
    public function boot(): void
    {
        // Boot logic here
    }
}
