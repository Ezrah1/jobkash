<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Authentication Service
 * 
 * Handles user authentication, registration, and session management.
 */
class AuthService
{
    private DatabaseService $db;

    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }

    /**
     * Authenticate user with email and password
     */
    public function login(string $email, string $password, bool $remember = false): ?array
    {
        try {
            $user = $this->getUserByEmail($email);
            
            if (!$user || !password_verify($password, $user['password_hash'])) {
                return null;
            }

            // Update last login
            $this->updateLastLogin($user['id']);

            // Start session
            $this->startSession($user, $remember);

            return $user;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Register a new user
     */
    public function register(array $data): ?array
    {
        try {
            // Validate required fields
            $required = ['email', 'password', 'first_name', 'last_name', 'role'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    throw new \Exception("Field {$field} is required");
                }
            }

            // Check if email already exists
            if ($this->getUserByEmail($data['email'])) {
                throw new \Exception("Email already exists");
            }

            // Validate password
            if (strlen($data['password']) < 8) {
                throw new \Exception("Password must be at least 8 characters long");
            }

            // Hash password
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

            // Insert user
            $sql = "INSERT INTO users (email, password_hash, first_name, last_name, role, status) 
                    VALUES (?, ?, ?, ?, ?, 'active')";
            
            $this->db->execute($sql, [
                $data['email'],
                $passwordHash,
                $data['first_name'],
                $data['last_name'],
                $data['role']
            ]);

            $userId = $this->db->lastInsertId();
            $user = $this->getUserById($userId);

            // Start session
            $this->startSession($user, false);

            return $user;
        } catch (Exception $e) {
            throw $e;
        }
    }

    /**
     * Get user by email
     */
    public function getUserByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM users WHERE email = ? AND status = 'active'";
        return $this->db->queryOne($sql, [$email]);
    }

    /**
     * Get user by ID
     */
    public function getUserById(int $id): ?array
    {
        $sql = "SELECT * FROM users WHERE id = ? AND status = 'active'";
        return $this->db->queryOne($sql, [$id]);
    }

    /**
     * Get current logged in user
     */
    public function getCurrentUser(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        return $this->getUserById((int)$_SESSION['user_id']);
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    /**
     * Logout user
     */
    public function logout(): void
    {
        session_destroy();
    }

    /**
     * Start user session
     */
    private function startSession(array $user, bool $remember = false): void
    {
        // Session is already started in index.php
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_role'] = $user['role'];
        
        // Get company name for employers
        if ($user['role'] === 'employer') {
            $company = $this->getUserCompany($user['id']);
            $_SESSION['company_name'] = $company['name'] ?? 'Company';
        }

        if ($remember) {
            // Set remember me cookie (30 days)
            $token = bin2hex(random_bytes(32));
            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
            
            // Store token in database (you'd need a remember_tokens table)
            // For now, we'll just set the cookie
        }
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
     * Update last login timestamp
     */
    private function updateLastLogin(int $userId): void
    {
        $sql = "UPDATE users SET last_login_at = NOW() WHERE id = ?";
        $this->db->execute($sql, [$userId]);
    }

    /**
     * Validate CSRF token
     */
    public function validateCsrfToken(string $token): bool
    {
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Generate CSRF token
     */
    public function generateCsrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}
