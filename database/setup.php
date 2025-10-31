<?php

declare(strict_types=1);

/**
 * Database Setup Script
 * 
 * Creates the database and all required tables for the Jobkash application.
 * Run this script to set up your database from scratch.
 */

// Load environment variables manually
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Database configuration
$host = $_ENV['DB_HOST'] ?? 'localhost';
$database = $_ENV['DB_DATABASE'] ?? 'jobkash';
$username = $_ENV['DB_USERNAME'] ?? 'root';
$password = $_ENV['DB_PASSWORD'] ?? '';

try {
    // Connect to MySQL server (without database)
    $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "✅ Connected to MySQL server\n";

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✅ Database '{$database}' created/verified\n";

    // Use the database
    $pdo->exec("USE `{$database}`");
    echo "✅ Switched to database '{$database}'\n";

    // Create tables
    createTables($pdo);

    echo "\n🎉 Database setup completed successfully!\n";
    echo "Database: {$database}\n";
    echo "Tables: 8 tables created\n";

} catch (PDOException $e) {
    echo "❌ Database setup failed: " . $e->getMessage() . "\n";
    exit(1);
}

/**
 * Create all database tables
 */
function createTables(PDO $pdo): void
{
    // Users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `email` VARCHAR(255) UNIQUE NOT NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `first_name` VARCHAR(100) NOT NULL,
            `last_name` VARCHAR(100) NOT NULL,
            `role` ENUM('job_seeker', 'employer', 'admin') NOT NULL DEFAULT 'job_seeker',
            `status` ENUM('active', 'inactive', 'suspended', 'pending_verification') DEFAULT 'pending_verification',
            `email_verified_at` TIMESTAMP NULL,
            `phone` VARCHAR(20) NULL,
            `profile_picture` VARCHAR(255) NULL,
            `bio` TEXT NULL,
            `location` VARCHAR(255) NULL,
            `timezone` VARCHAR(50) DEFAULT 'UTC',
            `preferences` JSON NULL,
            `last_login_at` TIMESTAMP NULL,
            `login_attempts` INT DEFAULT 0,
            `locked_until` TIMESTAMP NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX `idx_email` (`email`),
            INDEX `idx_role` (`role`),
            INDEX `idx_status` (`status`),
            INDEX `idx_location` (`location`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Users table created\n";

    // Companies table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `companies` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `name` VARCHAR(255) NOT NULL,
            `slug` VARCHAR(255) UNIQUE NOT NULL,
            `description` TEXT NULL,
            `logo` VARCHAR(255) NULL,
            `website` VARCHAR(255) NULL,
            `industry` VARCHAR(100) NULL,
            `company_size` ENUM('1-10', '11-50', '51-200', '201-500', '501-1000', '1000+') NULL,
            `founded_year` INT NULL,
            `headquarters` VARCHAR(255) NULL,
            `remote_policy` ENUM('remote', 'hybrid', 'onsite') NULL,
            `benefits` JSON NULL,
            `social_links` JSON NULL,
            `verified` BOOLEAN DEFAULT FALSE,
            `created_by` INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX `idx_slug` (`slug`),
            INDEX `idx_industry` (`industry`),
            INDEX `idx_verified` (`verified`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Companies table created\n";

    // Job categories table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `job_categories` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `slug` VARCHAR(100) UNIQUE NOT NULL,
            `description` TEXT NULL,
            `parent_id` INT NULL,
            `icon` VARCHAR(50) NULL,
            `color` VARCHAR(7) NULL,
            `sort_order` INT DEFAULT 0,
            `is_active` BOOLEAN DEFAULT TRUE,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX `idx_slug` (`slug`),
            INDEX `idx_parent_id` (`parent_id`),
            INDEX `idx_sort_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Job categories table created\n";

    // Jobs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `jobs` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `title` VARCHAR(255) NOT NULL,
            `slug` VARCHAR(255) UNIQUE NOT NULL,
            `company_id` INT NOT NULL,
            `description` TEXT NOT NULL,
            `requirements` TEXT NULL,
            `benefits` TEXT NULL,
            `location` VARCHAR(255) NOT NULL,
            `location_type` ENUM('remote', 'hybrid', 'onsite') DEFAULT 'onsite',
            `salary_min` DECIMAL(10,2) NULL,
            `salary_max` DECIMAL(10,2) NULL,
            `salary_currency` VARCHAR(3) DEFAULT 'USD',
            `salary_period` ENUM('hourly', 'daily', 'weekly', 'monthly', 'yearly') DEFAULT 'yearly',
            `job_type` ENUM('full_time', 'part_time', 'contract', 'internship', 'freelance') NOT NULL,
            `experience_level` ENUM('entry', 'junior', 'mid', 'senior', 'lead', 'executive') NULL,
            `category_id` INT NULL,
            `tags` JSON NULL,
            `application_url` VARCHAR(500) NULL,
            `application_email` VARCHAR(255) NULL,
            `source` ENUM('local', 'whatjobs_api') DEFAULT 'local',
            `external_id` VARCHAR(255) NULL,
            `external_url` VARCHAR(500) NULL,
            `status` ENUM('active', 'inactive', 'expired', 'filled') DEFAULT 'active',
            `featured` BOOLEAN DEFAULT FALSE,
            `urgent` BOOLEAN DEFAULT FALSE,
            `views_count` INT DEFAULT 0,
            `applications_count` INT DEFAULT 0,
            `expires_at` TIMESTAMP NULL,
            `created_by` INT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX `idx_slug` (`slug`),
            INDEX `idx_status` (`status`),
            INDEX `idx_location` (`location`),
            INDEX `idx_job_type` (`job_type`),
            INDEX `idx_salary_min` (`salary_min`),
            INDEX `idx_salary_max` (`salary_max`),
            INDEX `idx_featured` (`featured`),
            INDEX `idx_expires_at` (`expires_at`),
            INDEX `idx_source` (`source`),
            INDEX `idx_external_id` (`external_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Jobs table created\n";

    // Applications table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `applications` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `job_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `status` ENUM('pending', 'reviewed', 'shortlisted', 'interviewed', 'offered', 'rejected', 'withdrawn') DEFAULT 'pending',
            `cover_letter` TEXT NULL,
            `resume_path` VARCHAR(255) NULL,
            `portfolio_url` VARCHAR(255) NULL,
            `expected_salary` DECIMAL(10,2) NULL,
            `availability_date` DATE NULL,
            `notes` TEXT NULL,
            `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX `idx_status` (`status`),
            INDEX `idx_applied_at` (`applied_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Applications table created\n";

    // Saved jobs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `saved_jobs` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `user_id` INT NOT NULL,
            `job_id` INT NOT NULL,
            `notes` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            UNIQUE KEY `unique_saved_job` (`user_id`, `job_id`),
            INDEX `idx_user_id` (`user_id`),
            INDEX `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Saved jobs table created\n";

    // Job alerts table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `job_alerts` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `user_id` INT NOT NULL,
            `name` VARCHAR(100) NOT NULL,
            `keywords` TEXT NULL,
            `location` VARCHAR(255) NULL,
            `radius` INT DEFAULT 25,
            `job_types` JSON NULL,
            `salary_min` DECIMAL(10,2) NULL,
            `salary_max` DECIMAL(10,2) NULL,
            `categories` JSON NULL,
            `frequency` ENUM('daily', 'weekly', 'monthly') DEFAULT 'weekly',
            `is_active` BOOLEAN DEFAULT TRUE,
            `last_sent_at` TIMESTAMP NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX `idx_user_id` (`user_id`),
            INDEX `idx_is_active` (`is_active`),
            INDEX `idx_frequency` (`frequency`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ Job alerts table created\n";

    // API logs table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `api_logs` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `api_name` VARCHAR(50) NOT NULL,
            `endpoint` VARCHAR(255) NOT NULL,
            `request_params` JSON NULL,
            `response_data` JSON NULL,
            `response_code` INT NULL,
            `response_time_ms` INT NULL,
            `user_id` INT NULL,
            `ip_address` VARCHAR(45) NULL,
            `user_agent` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            INDEX `idx_api_name` (`api_name`),
            INDEX `idx_response_code` (`response_code`),
            INDEX `idx_created_at` (`created_at`),
            INDEX `idx_user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✅ API logs table created\n";
}
