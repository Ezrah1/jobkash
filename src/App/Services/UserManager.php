<?php

namespace App\Services;

use App\Services\DatabaseService;
use App\Services\ConfigurationManager;
use App\Services\CommunicationManager;

/**
 * Centralized User Manager
 * Handles all user-related functionality including authentication, profile management, and user operations
 */
class UserManager
{
    private $db;
    private $config;
    private $communicationManager;
    
    public function __construct(DatabaseService $db, ConfigurationManager $config = null)
    {
        $this->db = $db;
        $this->config = $config ?? new ConfigurationManager($db);
        $this->communicationManager = new CommunicationManager($db, $this->config);
    }
    
    /**
     * Create a new user
     */
    public function createUser(array $userData): array
    {
        try {
            // Validate required fields
            $requiredFields = ['email', 'password', 'first_name', 'last_name', 'user_type'];
            foreach ($requiredFields as $field) {
                if (empty($userData[$field])) {
                    throw new \Exception("Field {$field} is required");
                }
            }
            
            // Check if email already exists
            if ($this->userExists($userData['email'])) {
                throw new \Exception("Email already exists");
            }
            
            // Validate password strength
            if (strlen($userData['password']) < 8) {
                throw new \Exception("Password must be at least 8 characters long");
            }
            
            // Hash password
            $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // Prepare user data
            $userData['password'] = $hashedPassword;
            $userData['created_at'] = date('Y-m-d H:i:s');
            $userData['updated_at'] = date('Y-m-d H:i:s');
            $userData['is_active'] = 1;
            
            // Insert user
            $sql = "INSERT INTO users (email, password, first_name, last_name, user_type, phone, location, bio, skills, experience_level, is_active, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $userData['email'],
                $userData['password'],
                $userData['first_name'],
                $userData['last_name'],
                $userData['user_type'],
                $userData['phone'] ?? null,
                $userData['location'] ?? null,
                $userData['bio'] ?? null,
                $userData['skills'] ?? null,
                $userData['experience_level'] ?? null,
                $userData['is_active'],
                $userData['created_at'],
                $userData['updated_at']
            ];
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                $userId = $this->db->getLastInsertId();
                
                // Send welcome email
                $this->communicationManager->sendWelcomeEmail(
                    $userData['email'],
                    $userData['first_name'],
                    $userData['user_type']
                );
                
                // Create notification preferences
                $this->createDefaultNotificationPreferences($userId);
                
                return [
                    'success' => true,
                    'user_id' => $userId,
                    'message' => 'User created successfully'
                ];
            } else {
                throw new \Exception("Failed to create user");
            }
            
        } catch (\Exception $e) {
            error_log("Create user error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Authenticate user
     */
    public function authenticateUser(string $email, string $password): array
    {
        try {
            $sql = "SELECT * FROM users WHERE email = ? AND status = 'active'";
            $users = $this->db->query($sql, [$email]);
            
            if (empty($users)) {
                return [
                    'success' => false,
                    'message' => 'Invalid email or password'
                ];
            }
            
            $user = $users[0];
            
            if (!password_verify($password, $user['password_hash'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid email or password'
                ];
            }
            
            // Update last login
            $this->updateLastLogin($user['id']);
            
            // Remove password from response and map fields
            unset($user['password_hash']);
            $user['password'] = ''; // Add empty password field for compatibility
            $user['user_type'] = $user['role']; // Map role to user_type
            $user['is_active'] = ($user['status'] === 'active') ? 1 : 0; // Map status to is_active
            
            return [
                'success' => true,
                'user' => $user,
                'message' => 'Authentication successful'
            ];
            
        } catch (\Exception $e) {
            error_log("Authenticate user error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Authentication failed'
            ];
        }
    }
    
    /**
     * Get user by ID
     */
    public function getUserById(int $userId): ?array
    {
        try {
            $sql = "SELECT * FROM users WHERE id = ? AND is_active = 1";
            $users = $this->db->query($sql, [$userId]);
            
            if (!empty($users)) {
                $user = $users[0];
                unset($user['password']); // Remove password from response
                return $user;
            }
            
            return null;
            
        } catch (\Exception $e) {
            error_log("Get user by ID error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get user by email
     */
    public function getUserByEmail(string $email): ?array
    {
        try {
            $sql = "SELECT * FROM users WHERE email = ? AND is_active = 1";
            $users = $this->db->query($sql, [$email]);
            
            if (!empty($users)) {
                $user = $users[0];
                unset($user['password']); // Remove password from response
                return $user;
            }
            
            return null;
            
        } catch (\Exception $e) {
            error_log("Get user by email error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update user profile
     */
    public function updateUserProfile(int $userId, array $profileData): array
    {
        try {
            // Get current user data
            $currentUser = $this->getUserById($userId);
            if (!$currentUser) {
                throw new \Exception("User not found");
            }
            
            // Prepare update data
            $updateFields = [];
            $params = [];
            
            $allowedFields = ['first_name', 'last_name', 'phone', 'location', 'bio', 'skills', 'experience_level'];
            
            foreach ($allowedFields as $field) {
                if (isset($profileData[$field])) {
                    $updateFields[] = "{$field} = ?";
                    $params[] = $profileData[$field];
                }
            }
            
            if (empty($updateFields)) {
                throw new \Exception("No valid fields to update");
            }
            
            $updateFields[] = "updated_at = NOW()";
            $params[] = $userId;
            
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            
            $success = $this->db->execute($sql, $params);
            
            if ($success) {
                // Send profile update notification
                $this->communicationManager->sendSystemNotification(
                    $userId,
                    'Profile Updated',
                    'Your profile has been updated successfully.',
                    'success'
                );
                
                return [
                    'success' => true,
                    'message' => 'Profile updated successfully'
                ];
            } else {
                throw new \Exception("Failed to update profile");
            }
            
        } catch (\Exception $e) {
            error_log("Update user profile error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Change user password
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        try {
            // Get current user
            $sql = "SELECT password FROM users WHERE id = ? AND is_active = 1";
            $users = $this->db->query($sql, [$userId]);
            
            if (empty($users)) {
                throw new \Exception("User not found");
            }
            
            $user = $users[0];
            
            // Verify current password
            if (!password_verify($currentPassword, $user['password'])) {
                throw new \Exception("Current password is incorrect");
            }
            
            // Validate new password
            if (strlen($newPassword) < 8) {
                throw new \Exception("New password must be at least 8 characters long");
            }
            
            // Hash new password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Update password
            $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
            $success = $this->db->execute($sql, [$hashedPassword, $userId]);
            
            if ($success) {
                // Send password change notification
                $this->communicationManager->sendSystemNotification(
                    $userId,
                    'Password Changed',
                    'Your password has been changed successfully.',
                    'success'
                );
                
                return [
                    'success' => true,
                    'message' => 'Password changed successfully'
                ];
            } else {
                throw new \Exception("Failed to change password");
            }
            
        } catch (\Exception $e) {
            error_log("Change password error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Reset password
     */
    public function resetPassword(string $email, string $resetToken): array
    {
        try {
            // Get user by email
            $user = $this->getUserByEmail($email);
            if (!$user) {
                throw new \Exception("User not found");
            }
            
            // Generate new password
            $newPassword = $this->generateRandomPassword();
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Update password
            $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
            $success = $this->db->execute($sql, [$hashedPassword, $user['id']]);
            
            if ($success) {
                // Send password reset email
                $this->communicationManager->sendPasswordResetEmail($email, $resetToken);
                
                return [
                    'success' => true,
                    'message' => 'Password reset email sent',
                    'new_password' => $newPassword // In production, this should not be returned
                ];
            } else {
                throw new \Exception("Failed to reset password");
            }
            
        } catch (\Exception $e) {
            error_log("Reset password error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Deactivate user account
     */
    public function deactivateUser(int $userId): array
    {
        try {
            $sql = "UPDATE users SET is_active = 0, updated_at = NOW() WHERE id = ?";
            $success = $this->db->execute($sql, [$userId]);
            
            if ($success) {
                // Send deactivation notification
                $this->communicationManager->sendSystemNotification(
                    $userId,
                    'Account Deactivated',
                    'Your account has been deactivated.',
                    'warning'
                );
                
                return [
                    'success' => true,
                    'message' => 'Account deactivated successfully'
                ];
            } else {
                throw new \Exception("Failed to deactivate account");
            }
            
        } catch (\Exception $e) {
            error_log("Deactivate user error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Reactivate user account
     */
    public function reactivateUser(int $userId): array
    {
        try {
            $sql = "UPDATE users SET is_active = 1, updated_at = NOW() WHERE id = ?";
            $success = $this->db->execute($sql, [$userId]);
            
            if ($success) {
                // Send reactivation notification
                $this->communicationManager->sendSystemNotification(
                    $userId,
                    'Account Reactivated',
                    'Your account has been reactivated.',
                    'success'
                );
                
                return [
                    'success' => true,
                    'message' => 'Account reactivated successfully'
                ];
            } else {
                throw new \Exception("Failed to reactivate account");
            }
            
        } catch (\Exception $e) {
            error_log("Reactivate user error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get users by type
     */
    public function getUsersByType(string $userType, int $limit = 20, int $offset = 0): array
    {
        try {
            $sql = "SELECT * FROM users WHERE user_type = ? AND is_active = 1 ORDER BY created_at DESC LIMIT ? OFFSET ?";
            $users = $this->db->query($sql, [$userType, $limit, $offset]);
            
            // Remove passwords from response
            foreach ($users as &$user) {
                unset($user['password']);
            }
            
            return $users;
            
        } catch (\Exception $e) {
            error_log("Get users by type error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user statistics
     */
    public function getUserStats(): array
    {
        try {
            $stats = [];
            
            // Total users
            $totalResult = $this->db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
            $stats['total'] = $totalResult[0]['count'] ?? 0;
            
            // Users by type
            $typeResult = $this->db->query("SELECT user_type, COUNT(*) as count FROM users WHERE is_active = 1 GROUP BY user_type");
            $stats['by_type'] = [];
            foreach ($typeResult as $row) {
                $stats['by_type'][$row['user_type']] = $row['count'];
            }
            
            // New users this month
            $monthResult = $this->db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1 AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)");
            $stats['new_this_month'] = $monthResult[0]['count'] ?? 0;
            
            // Active users (logged in last 30 days)
            $activeResult = $this->db->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1 AND last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $stats['active'] = $activeResult[0]['count'] ?? 0;
            
            return $stats;
            
        } catch (\Exception $e) {
            error_log("Get user stats error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Check if user exists
     */
    public function userExists(string $email): bool
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM users WHERE email = ?";
            $result = $this->db->query($sql, [$email]);
            return ($result[0]['count'] ?? 0) > 0;
            
        } catch (\Exception $e) {
            error_log("User exists check error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update last login
     */
    private function updateLastLogin(int $userId): bool
    {
        try {
            $sql = "UPDATE users SET last_login_at = NOW() WHERE id = ?";
            return $this->db->execute($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Update last login error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate random password
     */
    private function generateRandomPassword(int $length = 12): string
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        $password = '';
        
        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $password;
    }
    
    /**
     * Create default notification preferences
     */
    private function createDefaultNotificationPreferences(int $userId): bool
    {
        try {
            $sql = "INSERT INTO notification_preferences (user_id, email_notifications, push_notifications, job_alerts, application_updates, system_updates, marketing_emails) 
                    VALUES (?, 1, 1, 1, 1, 1, 0)";
            
            return $this->db->execute($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Create default notification preferences error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user types
     */
    public function getUserTypes(): array
    {
        return [
            'admin' => 'Administrator',
            'employer' => 'Employer',
            'jobseeker' => 'Job Seeker'
        ];
    }
    
    /**
     * Get experience levels
     */
    public function getExperienceLevels(): array
    {
        return [
            'entry' => 'Entry Level',
            'mid' => 'Mid Level',
            'senior' => 'Senior Level',
            'executive' => 'Executive Level'
        ];
    }
    
    /**
     * Search users
     */
    public function searchUsers(string $query, int $limit = 20, int $offset = 0): array
    {
        try {
            $sql = "SELECT * FROM users WHERE is_active = 1 AND (
                first_name LIKE ? OR 
                last_name LIKE ? OR 
                email LIKE ? OR
                CONCAT(first_name, ' ', last_name) LIKE ?
            ) ORDER BY created_at DESC LIMIT ? OFFSET ?";
            
            $searchPattern = "%{$query}%";
            $users = $this->db->query($sql, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $limit, $offset]);
            
            // Remove passwords from response
            foreach ($users as &$user) {
                unset($user['password']);
            }
            
            return $users;
            
        } catch (\Exception $e) {
            error_log("Search users error: " . $e->getMessage());
            return [];
        }
    }
}
