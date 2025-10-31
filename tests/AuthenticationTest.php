<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use App\Services\DatabaseService;
use App\Services\UnifiedAuthService;
use App\Services\SessionValidator;
use PDO;

/**
 * Authentication System Tests
 * 
 * Comprehensive test suite for the unified authentication system
 */
class AuthenticationTest extends TestCase
{
    private DatabaseService $db;
    private UnifiedAuthService $authService;
    private SessionValidator $sessionValidator;
    private PDO $pdo;

    protected function setUp(): void
    {
        // Set up test database
        $this->pdo = new PDO(
            'mysql:host=localhost;dbname=jobkash_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $this->db = new DatabaseService($this->pdo);
        $this->authService = new UnifiedAuthService($this->db);
        $this->sessionValidator = new SessionValidator($this->authService);

        // Create test tables
        $this->createTestTables();
    }

    protected function tearDown(): void
    {
        // Clean up test data
        $this->cleanupTestData();
    }

    /**
     * Test user authentication with valid credentials
     */
    public function testValidAuthentication(): void
    {
        // Create test user
        $userData = [
            'email' => 'test@example.com',
            'password' => 'TestPassword123!',
            'first_name' => 'Test',
            'last_name' => 'User',
            'user_type' => 'job_seeker'
        ];

        $result = $this->authService->register($userData);
        $this->assertTrue($result['success']);

        // Test authentication
        $authResult = $this->authService->authenticate(
            $userData['email'],
            $userData['password']
        );

        $this->assertTrue($authResult['success']);
        $this->assertEquals('job_seeker', $authResult['user']['user_type']);
        $this->assertArrayHasKey('session', $authResult);
    }

    /**
     * Test authentication with invalid credentials
     */
    public function testInvalidAuthentication(): void
    {
        $result = $this->authService->authenticate(
            'nonexistent@example.com',
            'wrongpassword'
        );

        $this->assertFalse($result['success']);
        $this->assertEquals('AUTH_FAILED', $result['code']);
    }

    /**
     * Test rate limiting
     */
    public function testRateLimiting(): void
    {
        $email = 'ratelimit@example.com';
        
        // Make multiple failed attempts
        for ($i = 0; $i < 6; $i++) {
            $result = $this->authService->authenticate($email, 'wrongpassword');
        }

        // Should be rate limited
        $this->assertFalse($result['success']);
        $this->assertEquals('RATE_LIMITED', $result['code']);
    }

    /**
     * Test password strength validation
     */
    public function testPasswordValidation(): void
    {
        $weakPasswords = [
            '123', // Too short
            'password', // No special characters
            'Password', // No numbers
            'Password123' // No special characters
        ];

        foreach ($weakPasswords as $password) {
            $userData = [
                'email' => 'test@example.com',
                'password' => $password,
                'first_name' => 'Test',
                'last_name' => 'User',
                'user_type' => 'job_seeker'
            ];

            $result = $this->authService->register($userData);
            $this->assertFalse($result['success']);
            $this->assertEquals('PASSWORD_WEAK', $result['code']);
        }
    }

    /**
     * Test CSRF token validation
     */
    public function testCsrfTokenValidation(): void
    {
        // Generate valid token
        $validToken = $this->authService->generateCsrfToken();
        $this->assertTrue($this->authService->validateCsrfToken($validToken));

        // Test invalid token
        $this->assertFalse($this->authService->validateCsrfToken('invalid_token'));
    }

    /**
     * Test session validation
     */
    public function testSessionValidation(): void
    {
        // Test with no session
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertFalse($sessionData['is_logged_in']);

        // Create and authenticate user
        $userData = [
            'email' => 'session@example.com',
            'password' => 'TestPassword123!',
            'first_name' => 'Session',
            'last_name' => 'User',
            'user_type' => 'employer'
        ];

        $this->authService->register($userData);
        $authResult = $this->authService->authenticate(
            $userData['email'],
            $userData['password']
        );

        $this->assertTrue($authResult['success']);

        // Test session validation
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertTrue($sessionData['is_logged_in']);
        $this->assertEquals('employer', $sessionData['user_role']);
    }

    /**
     * Test role-based access control
     */
    public function testRoleBasedAccess(): void
    {
        // Test employer role
        $employerData = [
            'email' => 'employer@example.com',
            'password' => 'TestPassword123!',
            'first_name' => 'Employer',
            'last_name' => 'User',
            'user_type' => 'employer'
        ];

        $this->authService->register($employerData);
        $this->authService->authenticate($employerData['email'], $employerData['password']);

        $this->assertTrue($this->sessionValidator->isEmployer());
        $this->assertFalse($this->sessionValidator->isAdmin());
        $this->assertFalse($this->sessionValidator->isJobSeeker());
    }

    /**
     * Test session timeout
     */
    public function testSessionTimeout(): void
    {
        // Create and authenticate user
        $userData = [
            'email' => 'timeout@example.com',
            'password' => 'TestPassword123!',
            'first_name' => 'Timeout',
            'last_name' => 'User',
            'user_type' => 'job_seeker'
        ];

        $this->authService->register($userData);
        $this->authService->authenticate($userData['email'], $userData['password']);

        // Simulate session timeout
        $_SESSION['last_activity'] = time() - 7200; // 2 hours ago

        $sessionData = $this->sessionValidator->validateSession();
        $this->assertFalse($sessionData['is_logged_in']);
    }

    /**
     * Test logout functionality
     */
    public function testLogout(): void
    {
        // Create and authenticate user
        $userData = [
            'email' => 'logout@example.com',
            'password' => 'TestPassword123!',
            'first_name' => 'Logout',
            'last_name' => 'User',
            'user_type' => 'admin'
        ];

        $this->authService->register($userData);
        $this->authService->authenticate($userData['email'], $userData['password']);

        $this->assertTrue($this->sessionValidator->isLoggedIn());

        // Logout
        $this->authService->logout();

        $this->assertFalse($this->sessionValidator->isLoggedIn());
    }

    /**
     * Test navigation items generation
     */
    public function testNavigationItems(): void
    {
        // Test employer navigation
        $employerData = [
            'email' => 'nav@example.com',
            'password' => 'TestPassword123!',
            'first_name' => 'Nav',
            'last_name' => 'User',
            'user_type' => 'employer'
        ];

        $this->authService->register($employerData);
        $this->authService->authenticate($employerData['email'], $employerData['password']);

        $navItems = $this->sessionValidator->getNavigationItems();
        $this->assertArrayHasKey('main', $navItems);
        $this->assertArrayHasKey('dropdown', $navItems);
        $this->assertContains(['label' => 'Dashboard', 'url' => '/employer/dashboard'], $navItems['main']);
    }

    /**
     * Test account locking after failed attempts
     */
    public function testAccountLocking(): void
    {
        // Create user
        $userData = [
            'email' => 'lock@example.com',
            'password' => 'TestPassword123!',
            'first_name' => 'Lock',
            'last_name' => 'User',
            'user_type' => 'job_seeker'
        ];

        $this->authService->register($userData);

        // Get user ID
        $user = $this->db->queryOne("SELECT id FROM users WHERE email = ?", [$userData['email']]);
        $userId = $user['id'];

        // Make multiple failed attempts
        for ($i = 0; $i < 5; $i++) {
            $this->authService->authenticate($userData['email'], 'wrongpassword');
        }

        // Account should be locked
        $result = $this->authService->authenticate($userData['email'], $userData['password']);
        $this->assertFalse($result['success']);
        $this->assertEquals('ACCOUNT_LOCKED', $result['code']);
    }

    /**
     * Create test tables
     */
    private function createTestTables(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                last_name VARCHAR(100) NOT NULL,
                user_type ENUM('job_seeker', 'employer', 'admin') DEFAULT 'job_seeker',
                status ENUM('active', 'inactive', 'suspended', 'pending_verification') DEFAULT 'pending_verification',
                email_verified_at TIMESTAMP NULL,
                mfa_enabled TINYINT(1) DEFAULT 0,
                mfa_secret VARCHAR(32) NULL,
                verification_token VARCHAR(64) NULL,
                password_reset_token VARCHAR(64) NULL,
                password_reset_expires DATETIME NULL,
                failed_login_attempts INT DEFAULT 0,
                account_locked_until DATETIME NULL,
                company_id INT NULL,
                last_login_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS companies (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                description TEXT,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS user_activity_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                action VARCHAR(100) NOT NULL,
                metadata JSON DEFAULT NULL,
                ip_address VARCHAR(45) NOT NULL,
                user_agent TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    /**
     * Clean up test data
     */
    private function cleanupTestData(): void
    {
        $this->pdo->exec("DELETE FROM user_activity_logs");
        $this->pdo->exec("DELETE FROM users");
        $this->pdo->exec("DELETE FROM companies");
    }
}
