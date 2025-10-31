<?php

namespace App\Services;

use App\Services\DatabaseService;

/**
 * Centralized Notification Manager
 * Handles all notification-related functionality including in-app notifications, email notifications, and push notifications
 */
class NotificationManager
{
    private $db;
    
    public function __construct(DatabaseService $db)
    {
        $this->db = $db;
    }
    
    /**
     * Create a new notification
     */
    public function createNotification(int $userId, string $title, string $message, string $type = 'info', array $data = []): bool
    {
        try {
            $sql = "INSERT INTO notifications (user_id, title, message, type, data, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())";
            $dataJson = json_encode($data);
            
            return $this->db->execute($sql, [$userId, $title, $message, $type, $dataJson]);
            
        } catch (\Exception $e) {
            error_log("Create notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get notifications for a user
     */
    public function getUserNotifications(int $userId, int $limit = 20, int $offset = 0): array
    {
        try {
            $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?";
            return $this->db->query($sql, [$userId, $limit, $offset]);
            
        } catch (\Exception $e) {
            error_log("Get user notifications error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get unread notifications count for a user
     */
    public function getUnreadCount(int $userId): int
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
            $result = $this->db->query($sql, [$userId]);
            return $result[0]['count'] ?? 0;
            
        } catch (\Exception $e) {
            error_log("Get unread count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        try {
            $sql = "UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?";
            return $this->db->execute($sql, [$notificationId, $userId]);
            
        } catch (\Exception $e) {
            error_log("Mark as read error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(int $userId): bool
    {
        try {
            $sql = "UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0";
            return $this->db->execute($sql, [$userId]);
            
        } catch (\Exception $e) {
            error_log("Mark all as read error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete notification
     */
    public function deleteNotification(int $notificationId, int $userId): bool
    {
        try {
            $sql = "DELETE FROM notifications WHERE id = ? AND user_id = ?";
            return $this->db->execute($sql, [$notificationId, $userId]);
            
        } catch (\Exception $e) {
            error_log("Delete notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete old notifications (older than specified days)
     */
    public function deleteOldNotifications(int $daysOld = 30): int
    {
        try {
            $sql = "DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
            $this->db->execute($sql, [$daysOld]);
            
            return $this->db->getLastAffectedRows();
            
        } catch (\Exception $e) {
            error_log("Delete old notifications error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Create job application notification
     */
    public function createJobApplicationNotification(int $userId, string $jobTitle, string $companyName): bool
    {
        $title = "New Job Application";
        $message = "Your application for {$jobTitle} at {$companyName} has been submitted successfully.";
        $data = [
            'job_title' => $jobTitle,
            'company_name' => $companyName,
            'type' => 'application'
        ];
        
        return $this->createNotification($userId, $title, $message, 'success', $data);
    }
    
    /**
     * Create job status update notification
     */
    public function createJobStatusUpdateNotification(int $userId, string $jobTitle, string $status): bool
    {
        $title = "Job Status Update";
        $message = "The status of {$jobTitle} has been updated to {$status}.";
        $data = [
            'job_title' => $jobTitle,
            'status' => $status,
            'type' => 'status_update'
        ];
        
        return $this->createNotification($userId, $title, $message, 'info', $data);
    }
    
    /**
     * Create new application notification for employer
     */
    public function createNewApplicationNotificationForEmployer(int $userId, string $jobTitle, string $applicantName): bool
    {
        $title = "New Job Application";
        $message = "You have received a new application for {$jobTitle} from {$applicantName}.";
        $data = [
            'job_title' => $jobTitle,
            'applicant_name' => $applicantName,
            'type' => 'new_application'
        ];
        
        return $this->createNotification($userId, $title, $message, 'info', $data);
    }
    
    /**
     * Create job alert notification
     */
    public function createJobAlertNotification(int $userId, string $alertName, int $jobCount): bool
    {
        $title = "Job Alert";
        $message = "Your job alert '{$alertName}' found {$jobCount} new jobs.";
        $data = [
            'alert_name' => $alertName,
            'job_count' => $jobCount,
            'type' => 'job_alert'
        ];
        
        return $this->createNotification($userId, $title, $message, 'info', $data);
    }
    
    /**
     * Create system maintenance notification
     */
    public function createSystemMaintenanceNotification(int $userId, string $message, string $scheduledTime = null): bool
    {
        $title = "System Maintenance";
        $message = $scheduledTime ? "Scheduled maintenance: {$message} at {$scheduledTime}" : $message;
        $data = [
            'type' => 'system_maintenance',
            'scheduled_time' => $scheduledTime
        ];
        
        return $this->createNotification($userId, $title, $message, 'warning', $data);
    }
    
    /**
     * Create profile update notification
     */
    public function createProfileUpdateNotification(int $userId, string $updateType): bool
    {
        $title = "Profile Updated";
        $message = "Your profile has been updated: {$updateType}.";
        $data = [
            'update_type' => $updateType,
            'type' => 'profile_update'
        ];
        
        return $this->createNotification($userId, $title, $message, 'info', $data);
    }
    
    /**
     * Create company update notification
     */
    public function createCompanyUpdateNotification(int $userId, string $companyName, string $updateType): bool
    {
        $title = "Company Update";
        $message = "{$companyName} has updated their profile: {$updateType}.";
        $data = [
            'company_name' => $companyName,
            'update_type' => $updateType,
            'type' => 'company_update'
        ];
        
        return $this->createNotification($userId, $title, $message, 'info', $data);
    }
    
    /**
     * Create bulk notifications for multiple users
     */
    public function createBulkNotifications(array $userIds, string $title, string $message, string $type = 'info', array $data = []): int
    {
        $successCount = 0;
        
        foreach ($userIds as $userId) {
            if ($this->createNotification($userId, $title, $message, $type, $data)) {
                $successCount++;
            }
        }
        
        return $successCount;
    }
    
    /**
     * Get notification statistics
     */
    public function getNotificationStats(): array
    {
        try {
            $stats = [];
            
            // Total notifications
            $totalResult = $this->db->query("SELECT COUNT(*) as count FROM notifications");
            $stats['total'] = $totalResult[0]['count'] ?? 0;
            
            // Unread notifications
            $unreadResult = $this->db->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
            $stats['unread'] = $unreadResult[0]['count'] ?? 0;
            
            // Notifications by type
            $typeResult = $this->db->query("SELECT type, COUNT(*) as count FROM notifications GROUP BY type");
            $stats['by_type'] = [];
            foreach ($typeResult as $row) {
                $stats['by_type'][$row['type']] = $row['count'];
            }
            
            // Recent notifications (last 24 hours)
            $recentResult = $this->db->query("SELECT COUNT(*) as count FROM notifications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
            $stats['recent'] = $recentResult[0]['count'] ?? 0;
            
            return $stats;
            
        } catch (\Exception $e) {
            error_log("Notification stats error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get notification preferences for a user
     */
    public function getUserNotificationPreferences(int $userId): array
    {
        try {
            $sql = "SELECT * FROM notification_preferences WHERE user_id = ?";
            $result = $this->db->query($sql, [$userId]);
            
            if (empty($result)) {
                // Return default preferences
                return [
                    'email_notifications' => true,
                    'push_notifications' => true,
                    'job_alerts' => true,
                    'application_updates' => true,
                    'system_updates' => true,
                    'marketing_emails' => false
                ];
            }
            
            return $result[0];
            
        } catch (\Exception $e) {
            error_log("Get notification preferences error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Update notification preferences for a user
     */
    public function updateUserNotificationPreferences(int $userId, array $preferences): bool
    {
        try {
            $sql = "INSERT INTO notification_preferences (user_id, email_notifications, push_notifications, job_alerts, application_updates, system_updates, marketing_emails, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW()) 
                    ON DUPLICATE KEY UPDATE 
                    email_notifications = VALUES(email_notifications),
                    push_notifications = VALUES(push_notifications),
                    job_alerts = VALUES(job_alerts),
                    application_updates = VALUES(application_updates),
                    system_updates = VALUES(system_updates),
                    marketing_emails = VALUES(marketing_emails),
                    updated_at = NOW()";
            
            $params = [
                $userId,
                $preferences['email_notifications'] ?? true,
                $preferences['push_notifications'] ?? true,
                $preferences['job_alerts'] ?? true,
                $preferences['application_updates'] ?? true,
                $preferences['system_updates'] ?? true,
                $preferences['marketing_emails'] ?? false
            ];
            
            return $this->db->execute($sql, $params);
            
        } catch (\Exception $e) {
            error_log("Update notification preferences error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send push notification (placeholder for future implementation)
     */
    public function sendPushNotification(int $userId, string $title, string $message, array $data = []): bool
    {
        try {
            // This would integrate with push notification services like Firebase, OneSignal, etc.
            // For now, we'll just log the notification
            error_log("Push notification: User {$userId} - {$title}: {$message}");
            
            return true;
            
        } catch (\Exception $e) {
            error_log("Push notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get notification types
     */
    public function getNotificationTypes(): array
    {
        return [
            'info' => 'Information',
            'success' => 'Success',
            'warning' => 'Warning',
            'error' => 'Error',
            'application' => 'Application',
            'status_update' => 'Status Update',
            'job_alert' => 'Job Alert',
            'system_maintenance' => 'System Maintenance',
            'profile_update' => 'Profile Update',
            'company_update' => 'Company Update'
        ];
    }
    
    /**
     * Create notification table if it doesn't exist
     */
    public function createNotificationTable(): bool
    {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                type VARCHAR(50) DEFAULT 'info',
                data JSON,
                is_read BOOLEAN DEFAULT FALSE,
                read_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_is_read (is_read),
                INDEX idx_created_at (created_at)
            )";
            
            return $this->db->execute($sql);
            
        } catch (\Exception $e) {
            error_log("Create notification table error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create notification preferences table if it doesn't exist
     */
    public function createNotificationPreferencesTable(): bool
    {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS notification_preferences (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL UNIQUE,
                email_notifications BOOLEAN DEFAULT TRUE,
                push_notifications BOOLEAN DEFAULT TRUE,
                job_alerts BOOLEAN DEFAULT TRUE,
                application_updates BOOLEAN DEFAULT TRUE,
                system_updates BOOLEAN DEFAULT TRUE,
                marketing_emails BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id)
            )";
            
            return $this->db->execute($sql);
            
        } catch (\Exception $e) {
            error_log("Create notification preferences table error: " . $e->getMessage());
            return false;
        }
    }
}
