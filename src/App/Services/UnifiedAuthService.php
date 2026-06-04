<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use Exception;

/**
 * Unified Authentication Service
 * 
 * Centralized authentication system with enhanced security features:
 * - Secure password hashing (Argon2ID)
 * - Session management with secure cookies
 * - CSRF protection
 * - Rate limiting
 * - Role-based access control (RBAC)
 * - Audit logging
 * - MFA support
 */
class UnifiedAuthService
{
    private DatabaseService $db;
    private array $config;
    private int $maxLoginAttempts = 5;
    private int $lockoutDuration = 900; // 15 minutes
    private int $sessionTimeout = 3600; // 1 hour
    private int $rememberMeDuration = 2592000; // 30 days
    private ?array $usersTableColumns = null;
    private ?array $adminUsersTableColumns = null;

    public function __construct(DatabaseService $db, array $config = [])
    {
        $this->db = $db;
        $this->config = array_merge([
            'password_min_length' => 8,
            'password_require_special' => true,
            'session_secure' => isset($_SERVER['HTTPS']),
            'session_httponly' => true,
            'session_samesite' => 'Strict',
            'csrf_token_lifetime' => 3600,
            'rate_limit_window' => 900, // 15 minutes
            'rate_limit_max_attempts' => 5
        ], $config);
    }

    /**
     * Authenticate user with enhanced security
     */
    public function authenticate(string $email, string $password, bool $rememberMe = false, ?string $csrfToken = null): array
    {
        try {
            // Validate CSRF token if provided
            if ($csrfToken && !$this->validateCsrfToken($csrfToken)) {
                return $this->createErrorResponse('Invalid CSRF token', 'CSRF_ERROR');
            }

            // Check rate limiting
            if (!$this->checkRateLimit($email)) {
                return $this->createErrorResponse('Too many login attempts. Please try again later.', 'RATE_LIMITED');
            }

            // Get user from database
            $user = $this->getUserByEmail($email);
            if (!$user) {
                $this->logFailedAttempt($email, 'USER_NOT_FOUND');
                return $this->createErrorResponse('Invalid credentials', 'AUTH_FAILED');
            }

            // Check if account is locked
            if ($this->isAccountLocked($user['id'])) {
                return $this->createErrorResponse('Account is temporarily locked due to multiple failed attempts', 'ACCOUNT_LOCKED');
            }

            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                $this->handleFailedLogin($user['id']);
                $this->logFailedAttempt($email, 'INVALID_PASSWORD', $user['id']);
                return $this->createErrorResponse('Invalid credentials', 'AUTH_FAILED');
            }

            // Check if account is active
            if ($user['status'] !== 'active') {
                return $this->createErrorResponse('Account is not active. Please contact support.', 'ACCOUNT_INACTIVE');
            }

            // Reset failed attempts on successful login
            $this->resetFailedAttempts($user['id']);

            // Create secure session
            $sessionData = $this->createSecureSession($user, $rememberMe);

            // Log successful login
            $this->logActivity($user['id'], 'LOGIN_SUCCESS', [
                'ip_address' => $this->getClientIp(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'remember_me' => $rememberMe
            ]);

            return [
                'success' => true,
                'user' => $this->sanitizeUserData($user),
                'session' => $sessionData,
                'redirect_url' => $this->getDashboardUrl($user['user_type'] ?? $user['role'])
            ];

        } catch (Exception $e) {
            error_log("Authentication error: " . $e->getMessage());
            return $this->createErrorResponse('Authentication failed. Please try again.', 'SYSTEM_ERROR');
        }
    }

    /**
     * Request a password reset token
     */
    public function requestPasswordReset(string $email): array
    {
        try {
            $user = $this->getUserByEmail($email);
            if (!$user) {
                // Do not reveal account existence
                return ['success' => true, 'token' => null];
            }

            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            if (($user['auth_source'] ?? '') === 'admin_users') {
                $this->ensureAdminResetColumns();
                $this->db->execute(
                    "UPDATE admin_users SET password_reset_token = ?, password_reset_expires = ? WHERE id = ?",
                    [$token, $expiresAt, $user['id']]
                );
            } else {
                $this->ensureUserResetColumns();
                $this->db->execute(
                    "UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE id = ?",
                    [$token, $expiresAt, $user['id']]
                );
            }

            return [
                'success' => true,
                'token' => $token
            ];
        } catch (Exception $e) {
            error_log("Password reset request error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to create reset token'];
        }
    }

    /**
     * Reset password using a valid token
     */
    public function resetPassword(string $token, string $newPassword): array
    {
        try {
            $passwordValidation = $this->validatePassword($newPassword);
            if (!$passwordValidation['valid']) {
                return $this->createErrorResponse($passwordValidation['message'], 'PASSWORD_WEAK');
            }

            $user = $this->findUserByResetToken($token);
            if (!$user) {
                return $this->createErrorResponse('Invalid or expired reset token', 'TOKEN_INVALID');
            }

            $passwordHash = password_hash($newPassword, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 3
            ]);

            if (($user['auth_source'] ?? '') === 'admin_users') {
                $this->db->execute(
                    "UPDATE admin_users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE id = ?",
                    [$passwordHash, $user['id']]
                );
            } else {
                $this->db->execute(
                    "UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL WHERE id = ?",
                    [$passwordHash, $user['id']]
                );
            }

            return ['success' => true];
        } catch (Exception $e) {
            error_log("Password reset error: " . $e->getMessage());
            return $this->createErrorResponse('Failed to reset password', 'SYSTEM_ERROR');
        }
    }

    /**
     * Register new user with validation
     */
    public function register(array $userData): array
    {
        try {
            // Validate required fields
            $requiredFields = ['email', 'password', 'first_name', 'last_name', 'user_type'];
            foreach ($requiredFields as $field) {
                if (empty($userData[$field])) {
                    return $this->createErrorResponse("Field {$field} is required", 'VALIDATION_ERROR');
                }
            }

            // Validate email format
            if (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
                return $this->createErrorResponse('Invalid email format', 'VALIDATION_ERROR');
            }

            // Check if email already exists
            if ($this->getUserByEmail($userData['email'])) {
                return $this->createErrorResponse('Email already exists', 'EMAIL_EXISTS');
            }

            // Validate password strength
            $passwordValidation = $this->validatePassword($userData['password']);
            if (!$passwordValidation['valid']) {
                return $this->createErrorResponse($passwordValidation['message'], 'PASSWORD_WEAK');
            }

            // Hash password with Argon2ID
            $passwordHash = password_hash($userData['password'], PASSWORD_ARGON2ID, [
                'memory_cost' => 65536, // 64 MB
                'time_cost' => 4,       // 4 iterations
                'threads' => 3          // 3 threads
            ]);

            // Generate verification token
            $verificationToken = bin2hex(random_bytes(32));

            // Insert user
            $sql = "INSERT INTO users (
                email, password_hash, first_name, last_name, user_type, 
                status, verification_token, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, 'pending_verification', ?, NOW(), NOW())";

            $this->db->execute($sql, [
                $userData['email'],
                $passwordHash,
                $userData['first_name'],
                $userData['last_name'],
                $userData['user_type'],
                $verificationToken
            ]);

            $userId = $this->db->lastInsertId();

            // Log registration
            $this->logActivity($userId, 'USER_REGISTERED', [
                'ip_address' => $this->getClientIp(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);

            return [
                'success' => true,
                'user_id' => $userId,
                'verification_token' => $verificationToken,
                'message' => 'Registration successful. Please check your email for verification.'
            ];

        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            return $this->createErrorResponse('Registration failed. Please try again.', 'SYSTEM_ERROR');
        }
    }

    /**
     * Create secure session with proper cookie settings
     */
    private function createSecureSession(array $user, bool $rememberMe = false): array
    {
        // Regenerate session ID for security
        session_regenerate_id(true);

        $userType = $this->resolveUserType($user);

        // Set session data
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_type'] = $userType;
        $_SESSION['user_role'] = $userType;
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // Set company name for employers
        if ($userType === 'employer') {
            $company = $this->getUserCompany($user['id']);
            $_SESSION['company_name'] = $company['name'] ?? 'Company';
        }

        // Set admin name for admins
        if ($userType === 'admin') {
            $_SESSION['admin_name'] = $user['first_name'] . ' ' . $user['last_name'];
        }

        // Configure session cookie
        $cookieParams = [
            'lifetime' => $rememberMe ? $this->rememberMeDuration : $this->sessionTimeout,
            'path' => '/',
            'domain' => '',
            'secure' => $this->config['session_secure'],
            'httponly' => $this->config['session_httponly'],
            'samesite' => $this->config['session_samesite']
        ];

        session_set_cookie_params($cookieParams);

        // Set remember me cookie if requested
        if ($rememberMe) {
            $rememberToken = bin2hex(random_bytes(32));
            $expires = time() + $this->rememberMeDuration;
            
            setcookie('remember_token', $rememberToken, [
                'expires' => $expires,
                'path' => '/',
                'domain' => '',
                'secure' => $this->config['session_secure'],
                'httponly' => true,
                'samesite' => 'Strict'
            ]);

            // Store remember token in database
            $this->storeRememberToken($user['id'], $rememberToken, $expires);
        }

        return [
            'session_id' => session_id(),
            'expires_at' => $rememberMe ? time() + $this->rememberMeDuration : time() + $this->sessionTimeout,
            'remember_me' => $rememberMe
        ];
    }

    /**
     * Validate user session and return session data
     */
    public function validateSession(): array
    {
        // Check if user is logged in (more robust check)
        if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
            return [
                'is_logged_in' => false,
                'user_role' => null,
                'redirect_url' => '/auth/login'
            ];
        }

        // Check session timeout
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $this->sessionTimeout) {
            $this->logout();
            return [
                'is_logged_in' => false,
                'user_role' => null,
                'redirect_url' => '/auth/login'
            ];
        }

        // Update last activity
        $_SESSION['last_activity'] = time();

        // Get user role with fallback detection
        $userRole = $_SESSION['user_role'] ?? $_SESSION['user_type'] ?? null;
        $userRole = $this->normalizeSessionRole($userRole, $_SESSION['user_type'] ?? null);
        
        // If user_type is not set, try to determine from other session data
        if (!$userRole) {
            if (isset($_SESSION['company_name'])) {
                $userRole = 'employer';
            } elseif (isset($_SESSION['admin_name'])) {
                $userRole = 'admin';
            } else {
                $userRole = 'job_seeker';
            }
        }

        // Determine appropriate dashboard URL
        $dashboardUrl = $this->getDashboardUrl($userRole);

        return [
            'is_logged_in' => true,
            'user_role' => $userRole,
            'user_id' => $_SESSION['user_id'],
            'user_name' => $_SESSION['user_name'] ?? 'User',
            'user_email' => $_SESSION['user_email'] ?? '',
            'company_name' => $_SESSION['company_name'] ?? null,
            'admin_name' => $_SESSION['admin_name'] ?? null,
            'dashboard_url' => $dashboardUrl,
            'login_time' => $_SESSION['login_time'] ?? null,
            'last_activity' => $_SESSION['last_activity'] ?? null
        ];
    }

    /**
     * Logout user and destroy session
     */
    public function logout(): void
    {
        // Log logout activity
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'LOGOUT', [
                'ip_address' => $this->getClientIp(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        }

        // Clear remember me cookie
        if (isset($_COOKIE['remember_token'])) {
            $this->revokeRememberToken($_COOKIE['remember_token']);
            setcookie('remember_token', '', time() - 3600, '/', '', $this->config['session_secure'], true);
        }

        // Destroy session
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Generate CSRF token
     */
    public function generateCsrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF token
     */
    public function validateCsrfToken(string $token): bool
    {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }

        // Check token lifetime
        if ((time() - $_SESSION['csrf_token_time']) > $this->config['csrf_token_lifetime']) {
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Check rate limiting for login attempts
     */
    private function checkRateLimit(string $email): bool
    {
        $key = 'login_attempts_' . md5($email);
        $attempts = $_SESSION[$key] ?? [];
        
        // Clean old attempts
        $attempts = array_filter($attempts, function($timestamp) {
            return (time() - $timestamp) < $this->config['rate_limit_window'];
        });

        return count($attempts) < $this->config['rate_limit_max_attempts'];
    }

    /**
     * Handle failed login attempt
     */
    private function handleFailedLogin(int $userId): void
    {
        $attemptsColumn = $this->getLoginAttemptsColumn();
        if (!$attemptsColumn) {
            return;
        }

        $lockoutColumn = $this->getLockoutUntilColumn();
        if ($lockoutColumn) {
            $sql = "UPDATE users SET 
                    {$attemptsColumn} = {$attemptsColumn} + 1,
                    {$lockoutColumn} = CASE 
                        WHEN {$attemptsColumn} + 1 >= ? THEN DATE_ADD(NOW(), INTERVAL ? SECOND)
                        ELSE {$lockoutColumn}
                    END
                    WHERE id = ?";
            
            $this->db->execute($sql, [$this->maxLoginAttempts, $this->lockoutDuration, $userId]);
            return;
        }

        $sql = "UPDATE users SET {$attemptsColumn} = {$attemptsColumn} + 1 WHERE id = ?";
        $this->db->execute($sql, [$userId]);
    }

    /**
     * Reset failed login attempts
     */
    private function resetFailedAttempts(int $userId): void
    {
        $updates = [];
        $params = [];

        $attemptsColumn = $this->getLoginAttemptsColumn();
        if ($attemptsColumn) {
            $updates[] = "{$attemptsColumn} = 0";
        }

        $lockoutColumn = $this->getLockoutUntilColumn();
        if ($lockoutColumn) {
            $updates[] = "{$lockoutColumn} = NULL";
        }

        $lastLoginColumn = $this->getLastLoginColumn();
        if ($lastLoginColumn) {
            $updates[] = "{$lastLoginColumn} = NOW()";
        }

        if (!$updates) {
            return;
        }

        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        $params[] = $userId;

        $this->db->execute($sql, $params);
    }

    /**
     * Check if account is locked
     */
    private function isAccountLocked(int $userId): bool
    {
        $lockoutColumn = $this->getLockoutUntilColumn();
        if (!$lockoutColumn) {
            return false;
        }

        $sql = "SELECT {$lockoutColumn} FROM users WHERE id = ? AND {$lockoutColumn} > NOW()";
        $result = $this->db->queryOne($sql, [$userId]);
        return !empty($result);
    }

    /**
     * Get users table column map (cached)
     */
    private function getUsersTableColumns(): array
    {
        if ($this->usersTableColumns !== null) {
            return $this->usersTableColumns;
        }

        $columns = [];
        try {
            $results = $this->db->query("SHOW COLUMNS FROM users");
            foreach ($results as $row) {
                $field = strtolower($row['Field'] ?? '');
                if ($field !== '') {
                    $columns[$field] = true;
                }
            }
        } catch (Exception $e) {
            $columns = [];
        }

        $this->usersTableColumns = $columns;
        return $columns;
    }

    /**
     * Check if the users table has a column
     */
    private function hasUsersColumn(string $column): bool
    {
        $columns = $this->getUsersTableColumns();
        return isset($columns[strtolower($column)]);
    }

    /**
     * Find user by reset token (users or admin_users)
     */
    private function findUserByResetToken(string $token): ?array
    {
        if (empty($token)) {
            return null;
        }

        if ($this->hasAdminUsersColumn('password_reset_token') && $this->hasAdminUsersColumn('password_reset_expires')) {
            try {
                $admin = $this->db->queryOne(
                    "SELECT id, email FROM admin_users WHERE password_reset_token = ? AND password_reset_expires > NOW()",
                    [$token]
                );
                if ($admin) {
                    $admin['auth_source'] = 'admin_users';
                    return $admin;
                }
            } catch (Exception $e) {
                error_log("Admin reset token lookup error: " . $e->getMessage());
            }
        }

        if ($this->hasUsersColumn('password_reset_token') && $this->hasUsersColumn('password_reset_expires')) {
            try {
                $user = $this->db->queryOne(
                    "SELECT id, email FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW()",
                    [$token]
                );
                if ($user) {
                    $user['auth_source'] = 'users';
                    return $user;
                }
            } catch (Exception $e) {
                error_log("User reset token lookup error: " . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Get admin_users table columns (cached)
     */
    private function getAdminUsersTableColumns(): array
    {
        if ($this->adminUsersTableColumns !== null) {
            return $this->adminUsersTableColumns;
        }

        $columns = [];
        try {
            $results = $this->db->query("SHOW COLUMNS FROM admin_users");
            foreach ($results as $row) {
                $field = strtolower($row['Field'] ?? '');
                if ($field !== '') {
                    $columns[$field] = true;
                }
            }
        } catch (Exception $e) {
            $columns = [];
        }

        $this->adminUsersTableColumns = $columns;
        return $columns;
    }

    /**
     * Check if admin_users table has a column
     */
    private function hasAdminUsersColumn(string $column): bool
    {
        $columns = $this->getAdminUsersTableColumns();
        return isset($columns[strtolower($column)]);
    }

    /**
     * Ensure reset columns exist on users table
     */
    private function ensureUserResetColumns(): void
    {
        if (!$this->hasUsersColumn('password_reset_token')) {
            try {
                $this->db->execute("ALTER TABLE users ADD COLUMN password_reset_token varchar(64) DEFAULT NULL");
            } catch (Exception $e) {
                error_log("Failed to add users.password_reset_token: " . $e->getMessage());
            }
        }

        if (!$this->hasUsersColumn('password_reset_expires')) {
            try {
                $this->db->execute("ALTER TABLE users ADD COLUMN password_reset_expires datetime DEFAULT NULL");
            } catch (Exception $e) {
                error_log("Failed to add users.password_reset_expires: " . $e->getMessage());
            }
        }

        $this->usersTableColumns = null;
        $this->getUsersTableColumns();
    }

    /**
     * Ensure reset columns exist on admin_users table
     */
    private function ensureAdminResetColumns(): void
    {
        if (!$this->hasAdminUsersColumn('password_reset_token')) {
            try {
                $this->db->execute("ALTER TABLE admin_users ADD COLUMN password_reset_token varchar(64) DEFAULT NULL");
            } catch (Exception $e) {
                error_log("Failed to add admin_users.password_reset_token: " . $e->getMessage());
            }
        }

        if (!$this->hasAdminUsersColumn('password_reset_expires')) {
            try {
                $this->db->execute("ALTER TABLE admin_users ADD COLUMN password_reset_expires datetime DEFAULT NULL");
            } catch (Exception $e) {
                error_log("Failed to add admin_users.password_reset_expires: " . $e->getMessage());
            }
        }

        $this->adminUsersTableColumns = null;
        $this->getAdminUsersTableColumns();
    }

    /**
     * Determine login attempts column name
     */
    private function getLoginAttemptsColumn(): ?string
    {
        if ($this->hasUsersColumn('failed_login_attempts')) {
            return 'failed_login_attempts';
        }

        if ($this->hasUsersColumn('login_attempts')) {
            return 'login_attempts';
        }

        return null;
    }

    /**
     * Determine lockout timestamp column name
     */
    private function getLockoutUntilColumn(): ?string
    {
        if ($this->hasUsersColumn('account_locked_until')) {
            return 'account_locked_until';
        }

        if ($this->hasUsersColumn('locked_until')) {
            return 'locked_until';
        }

        return null;
    }

    /**
     * Determine last login column name
     */
    private function getLastLoginColumn(): ?string
    {
        if ($this->hasUsersColumn('last_login_at')) {
            return 'last_login_at';
        }

        return null;
    }

    /**
     * Get user by email (checks both users and admin_users tables)
     */
    private function getUserByEmail(string $email): ?array
    {
        // First check admin_users table (optional in some setups)
        try {
            $sql = "SELECT *, 'admin' as user_type FROM admin_users WHERE email = ? AND is_active = 1";
            $admin = $this->db->queryOne($sql, [$email]);
            
            if ($admin) {
                // Map admin fields to match user structure
                return [
                    'id' => $admin['id'],
                    'email' => $admin['email'],
                    'password_hash' => $admin['password_hash'],
                    'first_name' => $admin['first_name'],
                    'last_name' => $admin['last_name'],
                    'user_type' => 'admin',
                    'role' => $admin['role'],
                    'status' => $admin['is_active'] ? 'active' : 'inactive',
                    'username' => $admin['username'],
                    'admin_name' => $admin['first_name'] . ' ' . $admin['last_name'],
                    'auth_source' => 'admin_users'
                ];
            }
        } catch (Exception $e) {
            // If admin_users table doesn't exist, fall back to users table
            error_log("Admin lookup skipped: " . $e->getMessage());
        }
        
        // Fallback to users table
        $sql = "SELECT * FROM users WHERE email = ? AND status IN ('active', 'pending_verification')";
        $user = $this->db->queryOne($sql, [$email]);
        if ($user) {
            $user['auth_source'] = 'users';
        }
        return $user;
    }

    /**
     * Get user's company information
     */
    private function getUserCompany(int $userId): ?array
    {
        try {
            $sql = "SELECT c.* FROM companies c 
                    JOIN users u ON c.id = u.company_id 
                    WHERE u.id = ?";
            return $this->db->queryOne($sql, [$userId]);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Validate password strength
     */
    private function validatePassword(string $password): array
    {
        if (strlen($password) < $this->config['password_min_length']) {
            return [
                'valid' => false,
                'message' => "Password must be at least {$this->config['password_min_length']} characters long"
            ];
        }

        if ($this->config['password_require_special'] && !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least one special character'
            ];
        }

        return ['valid' => true, 'message' => 'Password is valid'];
    }

    /**
     * Get dashboard URL based on user type
     */
    private function getDashboardUrl(string $userType): string
    {
        return match($userType) {
            'employer' => '/employer/dashboard',
            'admin', 'super_admin', 'moderator' => '/admin/dashboard',
            'job_seeker' => '/jobseeker/dashboard',
            default => '/jobseeker/dashboard'
        };
    }

    /**
     * Resolve user type from user record
     */
    private function resolveUserType(array $user): string
    {
        $userType = $user['user_type'] ?? null;
        $role = $user['role'] ?? null;

        $adminRoles = ['admin', 'super_admin', 'moderator'];
        if (in_array($role, $adminRoles, true) || in_array($userType, $adminRoles, true)) {
            return $role ?: $userType ?: 'admin';
        }

        if ($userType) {
            return $this->normalizeRoleString($userType);
        }

        if ($role) {
            return $this->normalizeRoleString($role);
        }

        return 'job_seeker';
    }

    /**
     * Normalize session role preference
     */
    private function normalizeSessionRole(?string $userRole, ?string $userType): ?string
    {
        $adminRoles = ['admin', 'super_admin', 'moderator'];

        if (in_array($userRole, $adminRoles, true)) {
            return $userRole;
        }

        if (in_array($userType, $adminRoles, true)) {
            return $userType;
        }

        if ($userRole) {
            return $this->normalizeRoleString($userRole);
        }

        if ($userType) {
            return $this->normalizeRoleString($userType);
        }

        return null;
    }

    /**
     * Normalize role string variants
     */
    private function normalizeRoleString(string $role): string
    {
        $role = strtolower($role);
        if ($role === 'jobseeker') {
            return 'job_seeker';
        }
        return $role;
    }

    /**
     * Sanitize user data for response
     */
    private function sanitizeUserData(array $user): array
    {
        unset($user['password_hash'], $user['verification_token'], $user['password_reset_token']);
        return $user;
    }

    /**
     * Create error response
     */
    private function createErrorResponse(string $message, string $code): array
    {
        return [
            'success' => false,
            'error' => $message,
            'code' => $code
        ];
    }

    /**
     * Get client IP address
     */
    private function getClientIp(): string
    {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    /**
     * Log failed login attempt
     */
    private function logFailedAttempt(string $email, string $reason, ?int $userId = null): void
    {
        $key = 'login_attempts_' . md5($email);
        $attempts = $_SESSION[$key] ?? [];
        $attempts[] = time();
        $_SESSION[$key] = $attempts;

        $this->logActivity($userId, 'LOGIN_FAILED', [
            'email' => $email,
            'reason' => $reason,
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }

    /**
     * Log user activity
     */
    private function logActivity(?int $userId, string $action, array $metadata = []): void
    {
        try {
            $sql = "INSERT INTO user_activity_logs (user_id, action, metadata, ip_address, user_agent, created_at) 
                    VALUES (?, ?, ?, ?, ?, NOW())";
            
            $this->db->execute($sql, [
                $userId,
                $action,
                json_encode($metadata),
                $metadata['ip_address'] ?? $this->getClientIp(),
                $metadata['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''),
            ]);
        } catch (Exception $e) {
            error_log("Failed to log activity: " . $e->getMessage());
        }
    }

    /**
     * Store remember me token
     */
    private function storeRememberToken(int $userId, string $token, int $expires): void
    {
        try {
            $sql = "INSERT INTO remember_tokens (user_id, token, expires_at, created_at) 
                    VALUES (?, ?, FROM_UNIXTIME(?), NOW())";
            $this->db->execute($sql, [$userId, $token, $expires]);
        } catch (Exception $e) {
            error_log("Failed to store remember token: " . $e->getMessage());
        }
    }

    /**
     * Revoke remember me token
     */
    private function revokeRememberToken(string $token): void
    {
        try {
            $sql = "DELETE FROM remember_tokens WHERE token = ?";
            $this->db->execute($sql, [$token]);
        } catch (Exception $e) {
            error_log("Failed to revoke remember token: " . $e->getMessage());
        }
    }
}
