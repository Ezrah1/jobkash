<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application;
use App\Services\DatabaseService;

/**
 * Database Service Provider
 * 
 * Handles database-related service registration.
 */
class DatabaseServiceProvider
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
        // Database service is already registered in AppServiceProvider
    }

    /**
     * Boot services
     */
    public function boot(): void
    {
        // Test database connection
        try {
            $db = $this->app->make(DatabaseService::class);
            if (!$db->isConnected()) {
                error_log('Database connection failed');
            }
        } catch (\Exception $e) {
            error_log('Database service error: ' . $e->getMessage());
        }
    }
}
