<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use App\Services\DatabaseService;
use App\Services\UnifiedAuthService;
use App\Services\SessionValidator;
use PDO;

/**
 * Integration Tests for Authentication System
 * 
 * Tests the complete authentication flow including database interactions,
 * session management, and header integration
 */
class IntegrationTest extends TestCase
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
     * Test complete user registration and authentication flow
     */
    public function testCompleteUserFlow(): void
    {
        // 1. Register new user
        $userData = [
            'email' => 'integration@example.com',
            'password' => 'IntegrationTest123!',
            'first_name' => 'Integration',
            'last_name' => 'Test',
            'user_type' => 'job_seeker'
        ];

        $registerResult = $this->authService->register($userData);
        $this->assertTrue($registerResult['success']);
        $this->assertArrayHasKey('user_id', $registerResult);

        // 2. Verify user was created in database
        $user = $this->db->queryOne("SELECT * FROM users WHERE email = ?", [$userData['email']]);
        $this->assertNotNull($user);
        $this->assertEquals('pending_verification', $user['status']);

        // 3. Activate user
        $this->db->execute("UPDATE users SET status = 'active' WHERE id = ?", [$user['id']]);

        // 4. Authenticate user
        $authResult = $this->authService->authenticate(
            $userData['email'],
            $userData['password']
        );

        $this->assertTrue($authResult['success']);
        $this->assertArrayHasKey('session', $authResult);

        // 5. Verify session is valid
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertTrue($sessionData['is_logged_in']);
        $this->assertEquals('job_seeker', $sessionData['user_role']);

        // 6. Test role-based navigation
        $navItems = $this->sessionValidator->getNavigationItems();
        $this->assertArrayHasKey('main', $navItems);
        $this->assertContains(['label' => 'Dashboard', 'url' => '/jobseeker/dashboard'], $navItems['main']);

        // 7. Test logout
        $this->authService->logout();
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertFalse($sessionData['is_logged_in']);
    }

    /**
     * Test employer registration with company association
     */
    public function testEmployerRegistrationFlow(): void
    {
        // 1. Create company first
        $companyId = $this->db->execute(
            "INSERT INTO companies (name, description, status) VALUES (?, ?, 'active')",
            ['Test Company', 'A test company for integration testing']
        );

        // 2. Register employer
        $employerData = [
            'email' => 'employer@testcompany.com',
            'password' => 'EmployerTest123!',
            'first_name' => 'Employer',
            'last_name' => 'User',
            'user_type' => 'employer'
        ];

        $registerResult = $this->authService->register($employerData);
        $this->assertTrue($registerResult['success']);

        // 3. Associate with company
        $user = $this->db->queryOne("SELECT id FROM users WHERE email = ?", [$employerData['email']]);
        $this->db->execute(
            "UPDATE users SET company_id = ?, status = 'active' WHERE id = ?",
            [$companyId, $user['id']]
        );

        // 4. Authenticate
        $authResult = $this->authService->authenticate(
            $employerData['email'],
            $employerData['password']
        );

        $this->assertTrue($authResult['success']);

        // 5. Verify session includes company data
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertTrue($sessionData['is_logged_in']);
        $this->assertEquals('employer', $sessionData['user_role']);
        $this->assertArrayHasKey('company_name', $sessionData);
    }

    /**
     * Test admin registration and system access
     */
    public function testAdminRegistrationFlow(): void
    {
        // 1. Register admin
        $adminData = [
            'email' => 'admin@system.com',
            'password' => 'AdminTest123!',
            'first_name' => 'System',
            'last_name' => 'Admin',
            'user_type' => 'admin'
        ];

        $registerResult = $this->authService->register($adminData);
        $this->assertTrue($registerResult['success']);

        // 2. Activate admin
        $user = $this->db->queryOne("SELECT id FROM users WHERE email = ?", [$adminData['email']]);
        $this->db->execute("UPDATE users SET status = 'active' WHERE id = ?", [$user['id']]);

        // 3. Authenticate
        $authResult = $this->authService->authenticate(
            $adminData['email'],
            $adminData['password']
        );

        $this->assertTrue($authResult['success']);

        // 4. Verify admin session
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertTrue($sessionData['is_logged_in']);
        $this->assertEquals('admin', $sessionData['user_role']);

        // 5. Test admin navigation
        $navItems = $this->sessionValidator->getNavigationItems();
        $this->assertContains(['label' => 'Admin Dashboard', 'url' => '/admin/dashboard'], $navItems['dropdown']);
    }

    /**
     * Test session timeout and refresh
     */
    public function testSessionTimeoutAndRefresh(): void
    {
        // 1. Register and authenticate user
        $userData = [
            'email' => 'timeout@example.com',
            'password' => 'TimeoutTest123!',
            'first_name' => 'Timeout',
            'last_name' => 'User',
            'user_type' => 'job_seeker'
        ];

        $this->authService->register($userData);
        $this->db->execute("UPDATE users SET status = 'active' WHERE email = ?", [$userData['email']]);
        $this->authService->authenticate($userData['email'], $userData['password']);

        // 2. Verify session is active
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertTrue($sessionData['is_logged_in']);

        // 3. Simulate session timeout
        $_SESSION['last_activity'] = time() - 7200; // 2 hours ago

        // 4. Verify session is expired
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertFalse($sessionData['is_logged_in']);

        // 5. Re-authenticate
        $authResult = $this->authService->authenticate($userData['email'], $userData['password']);
        $this->assertTrue($authResult['success']);

        // 6. Refresh session
        $this->sessionValidator->refreshSession();
        $sessionData = $this->sessionValidator->validateSession();
        $this->assertTrue($sessionData['is_logged_in']);
    }

    /**
     * Test CSRF protection
     */
    public function testCsrfProtection(): void
    {
        // 1. Register and authenticate user
        $userData = [
            'email' => 'csrf@example.com',
            'password' => 'CsrfTest123!',
            'first_name' => 'CSRF',
            'last_name' => 'Test',
            'user_type' => 'job_seeker'
        ];

        $this->authService->register($userData);
        $this->db->execute("UPDATE users SET status = 'active' WHERE email = ?", [$userData['email']]);
        $this->authService->authenticate($userData['email'], $userData['password']);

        // 2. Generate valid CSRF token
        $validToken = $this->authService->generateCsrfToken();
        $this->assertTrue($this->authService->validateCsrfToken($validToken));

        // 3. Test authentication with CSRF token
        $authResult = $this->authService->authenticate(
            $userData['email'],
            $userData['password'],
            false,
            $validToken
        );
        $this->assertTrue($authResult['success']);

        // 4. Test with invalid CSRF token
        $authResult = $this->authService->authenticate(
            $userData['email'],
            $userData['password'],
            false,
            'invalid_token'
        );
        $this->assertFalse($authResult['success']);
        $this->assertEquals('CSRF_ERROR', $authResult['code']);
    }

    /**
     * Test rate limiting integration
     */
    public function testRateLimitingIntegration(): void
    {
        $email = 'ratelimit@example.com';
        
        // 1. Make multiple failed attempts
        for ($i = 0; $i < 6; $i++) {
            $result = $this->authService->authenticate($email, 'wrongpassword');
        }

        // 2. Verify rate limiting is active
        $this->assertFalse($result['success']);
        $this->assertEquals('RATE_LIMITED', $result['code']);

        // 3. Verify failed attempts are logged
        $logs = $this->db->query(
            "SELECT * FROM user_activity_logs WHERE action = 'LOGIN_FAILED' AND metadata LIKE ?",
            ['%"email":"' . $email . '"%']
        );
        $this->assertGreaterThan(0, count($logs));
    }

    /**
     * Test remember me functionality
     */
    public function testRememberMeFunctionality(): void
    {
        // 1. Register and authenticate with remember me
        $userData = [
            'email' => 'remember@example.com',
            'password' => 'RememberTest123!',
            'first_name' => 'Remember',
            'last_name' => 'User',
            'user_type' => 'job_seeker'
        ];

        $this->authService->register($userData);
        $this->db->execute("UPDATE users SET status = 'active' WHERE email = ?", [$userData['email']]);
        
        $authResult = $this->authService->authenticate(
            $userData['email'],
            $userData['password'],
            true // Remember me
        );

        $this->assertTrue($authResult['success']);
        $this->assertTrue($authResult['session']['remember_me']);

        // 2. Verify remember token is stored
        $tokens = $this->db->query(
            "SELECT * FROM remember_tokens WHERE user_id = ?",
            [$authResult['user']['id']]
        );
        $this->assertGreaterThan(0, count($tokens));
    }

    /**
     * Test password strength validation integration
     */
    public function testPasswordStrengthIntegration(): void
    {
        $weakPasswords = [
            '123',
            'password',
            'Password',
            'Password123'
        ];

        foreach ($weakPasswords as $password) {
            $userData = [
                'email' => 'strength@example.com',
                'password' => $password,
                'first_name' => 'Strength',
                'last_name' => 'Test',
                'user_type' => 'job_seeker'
            ];

            $result = $this->authService->register($userData);
            $this->assertFalse($result['success']);
            $this->assertEquals('PASSWORD_WEAK', $result['code']);
        }

        // Test strong password
        $userData['password'] = 'StrongPassword123!';
        $result = $this->authService->register($userData);
        $this->assertTrue($result['success']);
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

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS remember_tokens (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                token VARCHAR(64) UNIQUE NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_used_at TIMESTAMP NULL DEFAULT NULL
            )
        ");
    }

    /**
     * Clean up test data
     */
    private function cleanupTestData(): void
    {
        $this->pdo->exec("DELETE FROM remember_tokens");
        $this->pdo->exec("DELETE FROM user_activity_logs");
        $this->pdo->exec("DELETE FROM users");
        $this->pdo->exec("DELETE FROM companies");
    }
}
