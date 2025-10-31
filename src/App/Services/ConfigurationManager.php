<?php

namespace App\Services;

use App\Services\DatabaseService;

/**
 * Centralized Configuration Manager
 * Handles all application configuration, settings, and environment management
 */
class ConfigurationManager
{
    private $db;
    private $config;
    private $cache;
    
    public function __construct(DatabaseService $db = null)
    {
        $this->db = $db ?? new DatabaseService();
        $this->config = [];
        $this->cache = [];
        $this->loadConfiguration();
    }
    
    /**
     * Load configuration from environment and database
     */
    private function loadConfiguration(): void
    {
        // Load from environment variables
        $this->loadEnvironmentConfig();
        
        // Load from database settings
        $this->loadDatabaseConfig();
    }
    
    /**
     * Load configuration from environment variables
     */
    private function loadEnvironmentConfig(): void
    {
        $this->config = array_merge($this->config, [
            // Database Configuration
            'database' => [
                'host' => $_ENV['DB_HOST'] ?? 'localhost',
                'database' => $_ENV['DB_DATABASE'] ?? 'jobkash',
                'username' => $_ENV['DB_USERNAME'] ?? 'root',
                'password' => $_ENV['DB_PASSWORD'] ?? '',
                'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
                'port' => $_ENV['DB_PORT'] ?? 3306
            ],
            
            // Application Configuration
            'app' => [
                'name' => $_ENV['APP_NAME'] ?? 'Jobkash',
                'url' => $_ENV['APP_URL'] ?? 'http://localhost',
                'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
                'environment' => $_ENV['APP_ENV'] ?? 'production',
                'debug' => ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
                'version' => $_ENV['APP_VERSION'] ?? '1.0.0'
            ],
            
            // WhatJobs API Configuration
            'whatjobs' => [
                'base_url' => $_ENV['WHATJOBS_BASE_URL'] ?? 'https://api.whatjobs.com/api/v1/jobs.json',
                'default_publisher_id' => $_ENV['WHATJOBS_DEFAULT_PUBLISHER_ID'] ?? '3359',
                'cache_timeout' => (int)($_ENV['WHATJOBS_CACHE_TIMEOUT'] ?? 3600),
                'max_results' => (int)($_ENV['WHATJOBS_MAX_RESULTS'] ?? 50),
                'enabled' => ($_ENV['WHATJOBS_ENABLED'] ?? 'true') === 'true'
            ],
            
            // Search Configuration
            'search' => [
                'min_query_length' => (int)($_ENV['SEARCH_MIN_QUERY_LENGTH'] ?? 3),
                'max_suggestions' => (int)($_ENV['SEARCH_MAX_SUGGESTIONS'] ?? 10),
                'default_results_per_page' => (int)($_ENV['SEARCH_DEFAULT_RESULTS_PER_PAGE'] ?? 15),
                'max_results_per_page' => (int)($_ENV['SEARCH_MAX_RESULTS_PER_PAGE'] ?? 100),
                'enable_fuzzy_matching' => ($_ENV['SEARCH_ENABLE_FUZZY_MATCHING'] ?? 'true') === 'true',
                'enable_location_abbreviations' => ($_ENV['SEARCH_ENABLE_LOCATION_ABBREVIATIONS'] ?? 'true') === 'true'
            ],
            
            // Cache Configuration
            'cache' => [
                'enabled' => ($_ENV['CACHE_ENABLED'] ?? 'true') === 'true',
                'default_ttl' => (int)($_ENV['CACHE_DEFAULT_TTL'] ?? 3600),
                'driver' => $_ENV['CACHE_DRIVER'] ?? 'file',
                'path' => $_ENV['CACHE_PATH'] ?? 'storage/cache'
            ],
            
            // Security Configuration
            'security' => [
                'csrf_protection' => ($_ENV['SECURITY_CSRF_PROTECTION'] ?? 'true') === 'true',
                'rate_limiting' => ($_ENV['SECURITY_RATE_LIMITING'] ?? 'true') === 'true',
                'max_login_attempts' => (int)($_ENV['SECURITY_MAX_LOGIN_ATTEMPTS'] ?? 5),
                'session_timeout' => (int)($_ENV['SECURITY_SESSION_TIMEOUT'] ?? 7200),
                'password_min_length' => (int)($_ENV['SECURITY_PASSWORD_MIN_LENGTH'] ?? 8)
            ],
            
            // File Upload Configuration
            'upload' => [
                'max_file_size' => (int)($_ENV['UPLOAD_MAX_FILE_SIZE'] ?? 5242880), // 5MB
                'allowed_types' => explode(',', $_ENV['UPLOAD_ALLOWED_TYPES'] ?? 'jpg,jpeg,png,gif,pdf,doc,docx'),
                'path' => $_ENV['UPLOAD_PATH'] ?? 'public/uploads',
                'temp_path' => $_ENV['UPLOAD_TEMP_PATH'] ?? 'storage/temp'
            ],
            
            // Email Configuration
            'email' => [
                'driver' => $_ENV['MAIL_DRIVER'] ?? 'smtp',
                'host' => $_ENV['MAIL_HOST'] ?? 'localhost',
                'port' => (int)($_ENV['MAIL_PORT'] ?? 587),
                'username' => $_ENV['MAIL_USERNAME'] ?? '',
                'password' => $_ENV['MAIL_PASSWORD'] ?? '',
                'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
                'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@jobkash.com',
                'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'Jobkash'
            ]
        ]);
    }
    
    /**
     * Load configuration from database
     */
    private function loadDatabaseConfig(): void
    {
        try {
            // Load site settings
            $settings = $this->db->query("SELECT setting_key, setting_value FROM site_settings WHERE is_active = 1");
            foreach ($settings as $setting) {
                $this->config['site'][$setting['setting_key']] = $setting['setting_value'];
            }
            
            // Load WhatJobs publisher settings
            $publishers = $this->db->query("SELECT country_code, publisher_id FROM publisher_settings WHERE is_active = 1");
            foreach ($publishers as $publisher) {
                $this->config['whatjobs']['publishers'][$publisher['country_code']] = $publisher['publisher_id'];
            }
            
        } catch (\Exception $e) {
            error_log("Database configuration load error: " . $e->getMessage());
        }
    }
    
    /**
     * Get configuration value
     */
    public function get(string $key, $default = null)
    {
        $keys = explode('.', $key);
        $value = $this->config;
        
        foreach ($keys as $k) {
            if (is_array($value) && isset($value[$k])) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }
        
        return $value;
    }
    
    /**
     * Set configuration value
     */
    public function set(string $key, $value): void
    {
        $keys = explode('.', $key);
        $config = &$this->config;
        
        foreach ($keys as $k) {
            if (!isset($config[$k]) || !is_array($config[$k])) {
                $config[$k] = [];
            }
            $config = &$config[$k];
        }
        
        $config = $value;
    }
    
    /**
     * Get database configuration
     */
    public function getDatabaseConfig(): array
    {
        return $this->get('database', []);
    }
    
    /**
     * Get WhatJobs API configuration
     */
    public function getWhatJobsConfig(): array
    {
        return $this->get('whatjobs', []);
    }
    
    /**
     * Get search configuration
     */
    public function getSearchConfig(): array
    {
        return $this->get('search', []);
    }
    
    /**
     * Get security configuration
     */
    public function getSecurityConfig(): array
    {
        return $this->get('security', []);
    }
    
    /**
     * Get upload configuration
     */
    public function getUploadConfig(): array
    {
        return $this->get('upload', []);
    }
    
    /**
     * Get email configuration
     */
    public function getEmailConfig(): array
    {
        return $this->get('email', []);
    }
    
    /**
     * Check if feature is enabled
     */
    public function isFeatureEnabled(string $feature): bool
    {
        return $this->get("features.{$feature}", false) === true;
    }
    
    /**
     * Enable feature
     */
    public function enableFeature(string $feature): void
    {
        $this->set("features.{$feature}", true);
    }
    
    /**
     * Disable feature
     */
    public function disableFeature(string $feature): void
    {
        $this->set("features.{$feature}", false);
    }
    
    /**
     * Get all configuration
     */
    public function getAllConfig(): array
    {
        return $this->config;
    }
    
    /**
     * Save configuration to database
     */
    public function saveToDatabase(): bool
    {
        try {
            // Save site settings
            foreach ($this->config['site'] ?? [] as $key => $value) {
                $this->db->query("
                    INSERT INTO site_settings (setting_key, setting_value, is_active, updated_at) 
                    VALUES (?, ?, 1, NOW()) 
                    ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value), 
                    updated_at = NOW()
                ", [$key, $value]);
            }
            
            return true;
            
        } catch (\Exception $e) {
            error_log("Configuration save error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear configuration cache
     */
    public function clearCache(): void
    {
        $this->cache = [];
    }
    
    /**
     * Reload configuration
     */
    public function reload(): void
    {
        $this->config = [];
        $this->cache = [];
        $this->loadConfiguration();
    }
    
    /**
     * Get environment information
     */
    public function getEnvironmentInfo(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
            'app_environment' => $this->get('app.environment', 'unknown'),
            'app_debug' => $this->get('app.debug', false),
            'app_url' => $this->get('app.url', 'unknown'),
            'timezone' => $this->get('app.timezone', 'UTC'),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size')
        ];
    }
    
    /**
     * Validate configuration
     */
    public function validateConfig(): array
    {
        $errors = [];
        
        // Validate database configuration
        $dbConfig = $this->getDatabaseConfig();
        if (empty($dbConfig['host']) || empty($dbConfig['database'])) {
            $errors[] = 'Database configuration is incomplete';
        }
        
        // Validate WhatJobs configuration
        $whatJobsConfig = $this->getWhatJobsConfig();
        if ($whatJobsConfig['enabled'] && empty($whatJobsConfig['base_url'])) {
            $errors[] = 'WhatJobs API configuration is incomplete';
        }
        
        // Validate upload configuration
        $uploadConfig = $this->getUploadConfig();
        if (empty($uploadConfig['path']) || empty($uploadConfig['allowed_types'])) {
            $errors[] = 'Upload configuration is incomplete';
        }
        
        return $errors;
    }
}
