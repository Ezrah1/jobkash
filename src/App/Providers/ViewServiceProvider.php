<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application;
use App\Services\ViewService;

/**
 * View Service Provider
 * 
 * Handles view-related service registration and configuration.
 */
class ViewServiceProvider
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
        // View service is already registered in AppServiceProvider
    }

    /**
     * Boot services
     */
    public function boot(): void
    {
        // Share common data with all views
        $viewService = $this->app->make(ViewService::class);
        
        $viewService->shareData([
            'app_name' => $this->app->env('APP_NAME', 'Jobkash'),
            'app_url' => $this->app->env('APP_URL', 'http://localhost:8000'),
            'app_debug' => $this->app->isDebug(),
            'current_year' => date('Y'),
        ]);
    }
}
